<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Memproses pendaftaran akun baru (Penanggung Jawab, PIC, Admin SBUM, Kepala SBUM)
     */
    public function registerStore(Request $request)
    {
        // 1. Validasi Input (Mendukung 4 Role)
        $request->validate([
            'id_number' => 'required|numeric|unique:users,id_number',
            'name' => 'required|string|max:100',
            'email' => 'required|string|email|max:100|unique:users,email',
            'phone_number' => 'required|string|max:15',
            'role' => 'required|in:lecturer,pic,admin,kepala',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Gunakan DB Transaction agar jika gagal di salah satu tabel, data dibatalkan semua
        DB::beginTransaction();
        try {
            // 2. Simpan ke tabel users (Tabel Utama)
            DB::table('users')->insert([
                'id_number' => $request->id_number,
                'name' => $request->name,
                'email' => $request->email,
                'phone_number' => $request->phone_number,
                'password' => Hash::make($request->password),
                'role' => $request->role,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 3. Simpan ke tabel spesifik berdasarkan aktor (Role)
            if ($request->role === 'lecturer') {
                // Penanggung Jawab
                DB::table('lecturers')->insert([
                    'id_number' => $request->id_number,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($request->role === 'pic') {
                // PIC
                DB::table('pics')->insert([
                    'id_number' => $request->id_number,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($request->role === 'admin' || $request->role === 'kepala') {
                // Pegawai SBUM (Admin / Kepala)
                DB::table('pegawai_sbums')->insert([
                    'id_number' => $request->id_number,
                    'role' => $request->role === 'kepala' ? 'ketua' : 'admin',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();
            return redirect()->route('login')->with('success', 'Akun berhasil dibuat. Silakan Login!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => 'Gagal mendaftar: ' . $e->getMessage()]);
        }
    }

    /**
     * Memproses login pengguna (NIM/NIP/Email)
     */
    public function loginStore(Request $request)
    {
        // 1. Validasi Input Login
        $request->validate([
            'login_id' => 'required|string',
            'password' => 'required|string',
        ]);

        // 2. Deteksi apakah input berupa Email atau NIM/NIP (id_number)
        $fieldType = filter_var($request->login_id, FILTER_VALIDATE_EMAIL) ? 'email' : 'id_number';
        $requestId = $request->header('X-Request-ID') ?? (string) Str::uuid();

        // 3. Coba Autentikasi
        $credentials = [
            $fieldType => $request->login_id,
            'password' => $request->password,
        ];

        if (Auth::attempt($credentials, $request->has('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            // [AUDIT LOG] Catat Login Berhasil
            DB::table('audit_logs')->insert([
                'actor_id' => (string) $user->id_number,
                'actor_type' => $user->role,
                'event_type' => 'LOGIN_SUCCESS',
                'action' => 'LOGIN',
                'route' => $request->path(),
                'method' => $request->method(),
                'result' => 'SUCCESS',
                'status_code' => 200,
                'request_id' => $requestId,
                'ip_address' => $request->ip(),
                'details' => json_encode(['login_method' => $fieldType]),
                'created_at' => now(),
            ]);

            // Redirect otomatis sesuai dengan 4 role pengguna
            if ($user->role === 'lecturer' || $user->role === 'pj') {
                return redirect()->route('dashboard'); // Mengarah ke route Penanggung Jawab (/pj/dashboard)
            } elseif ($user->role === 'pic') {
                return redirect()->route('pic.dashboard'); // Mengarah ke route PIC (/pic/dashboard)
            } elseif ($user->role === 'admin') {
                return redirect()->route('admin.dashboard'); // Mengarah ke route Admin SBUM (/admin/dashboard)
            } elseif ($user->role === 'kepala') {
                return redirect()->route('kepala.dashboard'); // Mengarah ke route Kepala SBUM (/kepala/dashboard)
            }

            // Fallback default redirect
            return redirect()->route('dashboard');
        }

        // [AUDIT LOG] Catat Login Gagal
        $rawId = (string) $request->login_id;
        $maskedId = strlen($rawId) > 4
            ? substr($rawId, 0, 4) . str_repeat('*', strlen($rawId) - 4)
            : '***';

        DB::table('audit_logs')->insert([
            'actor_id' => null,
            'actor_type' => 'unknown_or_unverified',
            'event_type' => 'LOGIN_FAILED',
            'action' => 'LOGIN',
            'route' => $request->path(),
            'method' => $request->method(),
            'result' => 'FAILURE',
            'status_code' => 401,
            'request_id' => $requestId,
            'ip_address' => $request->ip(),
            'details' => json_encode([
                'login_method' => $fieldType,
                'attempted_identifier' => $maskedId
            ]),
            'created_at' => now(),
        ]);

        // Jika login gagal
        return back()->withErrors([
            'login_id' => 'NIM/NIP/Email atau password tidak ditemukan / salah.',
        ])->onlyInput('login_id');
    }

    /**
     * Memproses perubahan role user/pegawai & mencatat audit ROLE_CHANGED
     */
    public function ubahRole(Request $request, $id_number)
    {
        $targetUser = DB::table('users')->where('id_number', $id_number)->first();
        if (!$targetUser) {
            return response()->json([
                'status' => 'error',
                'message' => "User dengan NIM/NIP {$id_number} tidak ditemukan di tabel users.",
            ], 404);
        }

        $oldRole = $targetUser->role;
        $newRole = $request->input('role', $oldRole === 'admin' ? 'kepala' : 'admin');

        DB::transaction(function () use ($request, $id_number, $oldRole, $newRole) {
            // 1. Update role pada tabel users
            DB::table('users')->where('id_number', $id_number)->update([
                'role' => $newRole,
                'updated_at' => now(),
            ]);

            // 2. Sinkronkan role jika terdaftar di tabel pegawai_sbums
            if (DB::table('pegawai_sbums')->where('id_number', $id_number)->exists()) {
                DB::table('pegawai_sbums')->where('id_number', $id_number)->update([
                    'role' => $newRole === 'kepala' ? 'ketua' : 'admin',
                    'updated_at' => now(),
                ]);
            }

            // 3. [AUDIT LOG] Catat Perubahan Role (ROLE_CHANGED)
            $actor = Auth::user();
            DB::table('audit_logs')->insert([
                'actor_id' => (string) $actor->id_number,
                'actor_type' => $actor->role,
                'event_type' => 'ROLE_CHANGED',
                'action' => 'ASSIGN_ROLE',
                'object_type' => 'pegawai_sbums',
                'object_id' => (string) $id_number,
                'route' => $request->path(),
                'method' => $request->method(),
                'result' => 'SUCCESS',
                'status_code' => 200,
                'request_id' => $request->header('X-Request-ID') ?? (string) Str::uuid(),
                'ip_address' => $request->ip(),
                'details' => json_encode([
                    'old_role' => $oldRole,
                    'new_role' => $newRole,
                ]),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => "Role user {$id_number} berhasil diubah dari {$oldRole} menjadi {$newRole}.",
            'actor_id' => Auth::user()->id_number,
            'object_id' => $id_number,
            'old_role' => $oldRole,
            'new_role' => $newRole,
        ]);
    }

    /**
     * Memproses logout pengguna
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}