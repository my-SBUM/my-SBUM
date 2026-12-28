<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class MobileAuthController extends Controller
{
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:100', 'exists:users,email'],
        ]);

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            throw ValidationException::withMessages([
                'email' => 'Server email belum dikonfigurasi. Pengaturan SMTP/MAIL_MAILER perlu diaktifkan.',
            ]);
        }

        $status = Password::sendResetLink(['email' => $data['email']]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => 'Email reset kata sandi gagal dikirim. Silakan coba kembali.',
            ]);
        }

        return response()->json([
            'message' => 'Instruksi reset kata sandi telah dikirim ke email Anda.',
        ]);
    }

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
            'password' => [
                'required',
                'string',
                'min:8',
                'max:1024',
                'confirmed',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/\d/',
                'regex:/[!@#$%^&*]/',
            ],
        ]);

        $user = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $data) {
            $user = User::where('id_number', $request->user()->id_number)
                ->lockForUpdate()
                ->firstOrFail();

            if (($user->password_change_count ?? 0) >= 2) {
                return false;
            }

            if (! Hash::check($data['current_password'], $user->password)) {
                return null;
            }

            if (
                Hash::check($data['password'], $user->password) ||
                (! empty($user->previous_password_1) && Hash::check($data['password'], $user->previous_password_1)) ||
                (! empty($user->previous_password_2) && Hash::check($data['password'], $user->previous_password_2))
            ) {
                return 'duplicate';
            }

            $user->previous_password_2 = $user->previous_password_1;
            $user->previous_password_1 = $user->password;
            $user->password = Hash::make($data['password']);
            $user->password_change_count = ($user->password_change_count ?? 0) + 1;
            $user->save();

            return $user;
        });

        if ($user === false) {
            return response()->json([
                'message' => 'Batas penggantian kata sandi maksimal 2 kali telah tercapai.',
                'errors' => [
                    'password' => ['Batas penggantian kata sandi maksimal 2 kali telah tercapai.'],
                ],
            ], 422);
        }

        if ($user === null) {
            return response()->json([
                'message' => 'Kata sandi saat ini tidak sesuai.',
                'errors' => ['current_password' => ['Kata sandi saat ini tidak sesuai.']],
            ], 422);
        }

        if ($user === 'duplicate') {
            return response()->json([
                'message' => 'Kata sandi baru tidak boleh sama dengan 2 kata sandi sebelumnya.',
                'errors' => [
                    'password' => ['Kata sandi baru tidak boleh sama dengan 2 kata sandi sebelumnya.'],
                ],
            ], 422);
        }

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
            'password_change_count' => (int) ($user->password_change_count ?? 0),
            'password_change_remaining' => max(0, 2 - (int) ($user->password_change_count ?? 0)),
        ];
    }

    private function profileResponse(Request $request): JsonResponse
    {
        return response()->json($this->profileData($request))
            ->header('Cache-Control', 'no-store');
    }
}
