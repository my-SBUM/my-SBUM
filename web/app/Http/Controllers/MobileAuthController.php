<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MobileAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_number' => ['required', 'string', 'regex:/^[0-9]{1,18}$/', 'unique:users,id_number'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'regex:/^[0-9]{8,15}$/'],
            'password' => ['required', 'string', 'min:8', 'max:1024', 'confirmed', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
        ]);

        User::create([
            'id_number' => $data['id_number'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone_number' => $data['phone_number'],
            'password' => Hash::make($data['password']),
            'role' => 'mahasiswa',
        ]);

        return response()->json(['message' => 'Pendaftaran berhasil. Silakan masuk.'], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        $field = ctype_digit($data['identifier']) ? 'id_number' : 'email';
        $user = User::where($field, $data['identifier'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->is_active) {
            return response()->json(['message' => 'Identitas atau kata sandi salah, atau akun tidak aktif.'], 401);
        }

        $token = $user->createToken('mobile', ['mobile'], now()->addDay());

        return response()->json(['token' => $token->plainTextToken], 200, ['Cache-Control' => 'no-store']);
    }

    public function me(Request $request): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);

        return $this->profileResponse($request);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->is_active, 401);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email,'.$user->id_number.',id_number'],
            'phone_number' => ['required', 'string', 'regex:/^[0-9]{8,15}$/'],
        ]);

        $user->fill($data)->save();

        return $this->profileResponse($request);
    }

    public function updateProfilePicture(Request $request): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);
        $request->validate([
            'profile_picture' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $previousPath = $user->profile_picture;
        $newPath = $request->file('profile_picture')->storePublicly('profile-photos', 'public');

        if ($newPath === false) {
            return response()->json(['message' => 'Foto profil gagal diunggah.'], 500);
        }

        try {
            $user->profile_picture = $newPath;
            $user->save();
        } catch (\Throwable $error) {
            if (! Storage::disk('public')->delete($newPath)) {
                Log::warning('Failed to remove a profile photo after the mobile profile update failed.', [
                    'id_number' => $user->id_number,
                    'path' => $newPath,
                ]);
            }

            throw $error;
        }

        if ($previousPath !== null && $previousPath !== $newPath
            && ! Storage::disk('public')->delete($previousPath)) {
            Log::warning('Failed to delete the previous mobile profile photo.', [
                'id_number' => $user->id_number,
                'path' => $previousPath,
            ]);
        }

        return $this->profileResponse($request);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:1024', 'confirmed', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Kata sandi saat ini tidak sesuai.',
                'errors' => ['current_password' => ['Kata sandi saat ini tidak sesuai.']],
            ], 422);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        return response()->json(['message' => 'Kata sandi berhasil diubah.']);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function profileData(Request $request): array
    {
        $user = $request->user();
        $pictureUrl = $user->profile_picture === null
            ? null
            : Storage::disk('public')->url($user->profile_picture);

        if ($pictureUrl !== null && str_starts_with($pictureUrl, '/')) {
            $pictureUrl = $request->getSchemeAndHttpHost().$pictureUrl;
        }

        return [
            'id_number' => $user->id_number,
            'name' => $user->name,
            'role' => $user->role,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'profile_picture' => $pictureUrl,
        ];
    }

    private function profileResponse(Request $request): JsonResponse
    {
        return response()->json($this->profileData($request))
            ->header('Cache-Control', 'no-store');
    }
}
