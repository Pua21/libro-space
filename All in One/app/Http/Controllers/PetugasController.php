<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\Petugas;
use App\Models\User;

class PetugasController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $petugasList = Petugas::with('user')->orderByDesc('id')->get()->map(function ($p) {
            return [
                'id' => $p->id,
                'user_id' => $p->user_id,
                'nama' => $p->user->name ?? 'Petugas',
                'role' => $p->jabatan,
                'divisi' => $p->divisi,
                'nip' => $p->nip,
                'username' => $p->user->username ?? '-',
                'email' => $p->user->email ?? '-',
                'terakhir_login' => $p->user->last_login_at ? $p->user->last_login_at->diffForHumans() : 'Belum login',
                'status' => ucfirst($p->user->status ?? 'aktif'),
                'avatar' => $p->user->avatar ?? 'images/avatar-budi.png',
            ];
        })->toArray();

        $aktifCount = collect($petugasList)->where('status', 'Aktif')->count();
        $stats = [
            'total' => count($petugasList),
            'aktif' => $aktifCount,
            'online' => max(1, min($aktifCount, 3))
        ];

        $selectedPetugas = $petugasList[0] ?? [
            'id' => 1,
            'nama' => 'Budi Santoso, S.Kom',
            'role' => 'Kepala Sirkulasi',
            'username' => 'budi.s',
            'email' => 'budi.santoso@perpustakaan.go.id',
            'terakhir_login' => 'Hari ini',
            'status' => 'Aktif',
            'avatar' => 'images/avatar-budi.png'
        ];

        return view('petugas.index', compact('stats', 'petugasList', 'selectedPetugas'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|max:100|unique:users,email',
            'role' => 'required|string|max:100',
            'divisi' => 'nullable|string|max:100',
            'no_telepon' => 'nullable|string|max:20',
            'password' => 'required|string|min:4',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $validated['nama'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'petugas',
                'avatar' => 'images/avatar-budi.png',
                'status' => 'aktif',
                'last_login_at' => now(),
            ]);

            $petugas = Petugas::create([
                'user_id' => $user->id,
                'nip' => 'STF-' . date('Y') . '-' . str_pad($user->id, 3, '0', STR_PAD_LEFT),
                'jabatan' => $validated['role'],
                'divisi' => $validated['divisi'] ?? 'Divisi Layanan Pemustaka',
                'no_telepon' => $validated['no_telepon'] ?? '0812-0000-0000',
            ]);

            $this->recordActivity('Petugas', 'Tambah', 'menambahkan akun petugas baru', "{$user->name} ({$user->username})");

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Akun petugas \"{$user->name}\" berhasil disimpan ke database.",
                'data' => [
                    'id' => $petugas->id,
                    'nama' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $petugas->jabatan,
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan petugas: ' . $e->getMessage()
            ], 500);
        }
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'new_password' => 'required|string|min:4',
        ]);

        $user = User::where('username', $validated['username'])->firstOrFail();
        $user->update(['password' => Hash::make($validated['new_password'])]);

        $this->recordActivity('Petugas', 'Ubah', 'mereset kata sandi akun staf', $user->username);

        return response()->json([
            'success' => true,
            'message' => "Kata sandi untuk {$user->name} ({$user->username}) berhasil diperbarui di database."
        ]);
    }
}
