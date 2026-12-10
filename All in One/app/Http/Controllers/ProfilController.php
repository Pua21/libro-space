<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\User;

class ProfilController extends Controller
{
    use LogsActivity;

    protected function resolveUser(): User
    {
        $user = Auth::user();
        if (!$user && session()->has('authenticated_user')) {
            $user = User::with('penjaga')->find(session('authenticated_user.id'));
        }
        if (!$user) {
            $user = User::with('penjaga')->where('role', 'admin')->first() ?? User::first();
        }
        return $user;
    }

    public function index(Request $request)
    {
        $user = $this->resolveUser();
        $penjaga = $user?->penjaga;

        $profil = [
            'nama' => $user->name ?? 'Admin Perpustakaan, S.Kom',
            'role' => 'Super Administrator',
            'username' => $user->username ?? 'admin.utama',
            'email' => $user->email ?? 'admin@perpustakaan.go.id',
            'kontak' => $penjaga->no_telepon ?? '0812-3456-7890',
            'nip' => $penjaga->nip ?? 'ADM-2024-001',
            'jabatan' => $penjaga->jabatan ?? 'Kepala Pengelola Sistem & TI',
            'divisi' => $penjaga->divisi ?? 'UPT Perpustakaan Pusat',
            'bergabung' => $user && $user->created_at ? $user->created_at->format('d F Y') : '12 Januari 2024',
            'terakhir_login' => $user && $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Hari ini',
            'hak_akses' => 'Akses Penuh (Super Admin)',
            'status' => 'Aktif & Terverifikasi',
            'avatar' => $user->avatar ?? 'images/avatar-admin.png'
        ];

        return view('profil.index', compact('profil'));
    }

    public function update(Request $request)
    {
        $user = $this->resolveUser();

        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'email' => 'required|email|max:100|unique:users,email,' . $user->id,
            'kontak' => 'required|string|max:20',
            'jabatan' => 'nullable|string|max:100',
            'divisi' => 'nullable|string|max:100',
        ]);

        $user->update([
            'name' => $validated['nama'],
            'email' => $validated['email'],
        ]);

        if ($user->penjaga) {
            $user->penjaga->update([
                'no_telepon' => $validated['kontak'],
                'jabatan' => $validated['jabatan'] ?? $user->penjaga->jabatan,
                'divisi' => $validated['divisi'] ?? $user->penjaga->divisi,
            ]);
        }

        if (session()->has('authenticated_user')) {
            $sess = session('authenticated_user');
            $sess['nama'] = $user->name;
            $sess['email'] = $user->email;
            session(['authenticated_user' => $sess]);
        }

        $this->recordActivity('Profil', 'Ubah', 'memperbarui informasi profil akun', $user->username);

        return response()->json([
            'success' => true,
            'message' => 'Informasi profil berhasil disimpan ke database.'
        ]);
    }

    public function updatePassword(Request $request)
    {
        $user = $this->resolveUser();

        $validated = $request->validate([
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if (!Hash::check($validated['old_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi lama tidak cocok!'
            ], 422);
        }

        $user->update(['password' => Hash::make($validated['new_password'])]);
        $this->recordActivity('Profil', 'Login_Keamanan', 'mengubah kata sandi akun', $user->username);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui di database.'
        ]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        $user = $this->resolveUser();
        $file = $request->file('avatar');
        $fileName = 'avatar_admin_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('avatars', $fileName, 'public');
        $avatarPath = 'storage/' . $path;

        $user->update(['avatar' => $avatarPath]);

        if (session()->has('authenticated_user')) {
            $sess = session('authenticated_user');
            $sess['avatar'] = $avatarPath;
            session(['authenticated_user' => $sess]);
        }

        $this->recordActivity('Profil', 'Ubah', 'mengganti foto profil administrator', $user->username);

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'avatar_url' => asset($avatarPath),
        ]);
    }
}
