<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class KepalaController extends Controller
{
    /**
     * Menampilkan daftar admin
     */
    public function indexAdmin(Request $request)
    {
        $search = $request->input('search');

        $hasIsActive = Schema::hasColumn('users', 'is_active');

        $totalActive = $hasIsActive
            ? DB::table('users')->where('is_active', 1)->count()
            : DB::table('users')->count();

        $picCount = DB::table('users')
            ->where('role', 'pic')
            ->count();

        $lecturerCount = DB::table('users')
            ->where('role', 'lecturer')
            ->count();

        $inactiveCount = $hasIsActive
            ? DB::table('users')->where('is_active', 0)->count()
            : 0;

        $query = DB::table('users')
            ->whereIn('role', ['admin', 'pic', 'kepala', 'lecturer']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('id_number', 'like', "%{$search}%");
            });
        }

        $admins = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        return view('kepala.kelola-admin', compact(
            'admins',
            'totalActive',
            'picCount',
            'lecturerCount',
            'inactiveCount',
            'search'
        ));
    }

    /**
     * Menampilkan form tambah admin baru
     */
    public function createAdmin()
    {
        return view('kepala.tambah-admin');
    }

    /**
     * Memproses penyimpanan admin baru ke database
     */
    public function storeAdmin(Request $request)
    {
        // 1. Validasi Input Form (Password menggantikan department)
        $request->validate([
            'name' => 'required|string|max:100',
            'id_number' => 'required|numeric|unique:users,id_number',
            'email' => 'required|email|max:100|unique:users,email',
            'phone_number' => 'required|string|max:20',
            'password' => 'required|string|min:6',
        ]);

        // Format nomor telepon
        $phoneNumber = ltrim($request->phone_number, '+62');
        $phoneNumber = '08' . ltrim($phoneNumber, '0');

        DB::beginTransaction();
        try {
            // 2. Hash password yang diinputkan
            $hashedPassword = Hash::make($request->password);

            $insertData = [
                'id_number' => $request->id_number,
                'name' => $request->name,
                'email' => $request->email,
                'phone_number' => $phoneNumber,
                'password' => $hashedPassword,
                'role' => 'admin', // Role default admin SBUM
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('users', 'is_active')) {
                $insertData['is_active'] = 1;
            }

            // Simpan ke tabel users (Tanpa kolom department untuk menghindari error 1054)
            DB::table('users')->insert($insertData);

            DB::commit();

            return redirect()->route('admin.kepala')->with('success', 'Administrator baru berhasil ditambahkan!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menyimpan data admin: ' . $e->getMessage());
        }
    }

    /**
     * Memperbarui status akun admin (nama & NIP/NIM terkunci)
     */
    public function updateAdmin(Request $request, $id)
    {
        $request->validate([
            'is_active' => 'required|in:0,1',
        ]);

        $admin = DB::table('users')->where('id_number', $id)->first();
        if (!$admin) {
            return back()->with('error', 'Data admin tidak ditemukan.');
        }

        if (!Schema::hasColumn('users', 'is_active')) {
            return back()->with('error', 'Kolom is_active belum tersedia di tabel users.');
        }

        DB::table('users')
            ->where('id_number', $id)
            ->update([
                'is_active' => (int) $request->is_active,
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Status akun admin berhasil diperbarui.');
    }

    /**
     * Menghapus akun admin dari database
     */
    public function destroyAdmin($id)
    {
        $deleted = DB::table('users')
            ->where('id_number', $id)
            ->delete();

        if (!$deleted) {
            return back()->with('error', 'Data admin tidak ditemukan atau sudah dihapus.');
        }

        return back()->with('success', 'Akun admin berhasil dihapus.');
    }
}