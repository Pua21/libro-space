<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\Penjaga;
use App\Models\User;

class PenjagaController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $penjagaList = Penjaga::with('user')->orderByDesc('id')->get()->map(function ($p) {
            return [
                'id' => $p->id,
                'user_id' => $p->user_id,
                'nama' => $p->user->name ?? 'Penjaga',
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

        $aktifCount = collect($penjagaList)->where('status', 'Aktif')->count();
        $stats = [
            'total' => count($penjagaList),
            'aktif' => $aktifCount,
            'online' => max(1, min($aktifCount, 3)),
        ];

        $selectedPenjaga = $penjagaList[0] ?? [
            'id' => 0,
            'nama' => 'Belum Ada Penjaga',
            'role' => 'Penjaga Meja Sirkulasi',
            'username' => '-',
            'email' => '-',
            'terakhir_login' => '-',
            'status' => 'Aktif',
            'avatar' => 'images/avatar-budi.png',
        ];

        return view('penjaga.index', compact('stats', 'penjagaList', 'selectedPenjaga'));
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
            'password' => 'required|string|min:6',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $validated['nama'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'penjaga',
                'avatar' => 'images/avatar-budi.png',
                'status' => 'aktif',
                'last_login_at' => now(),
            ]);

            $penjaga = Penjaga::create([
                'user_id' => $user->id,
                'nip' => 'PNJ-' . date('Y') . '-' . str_pad($user->id, 3, '0', STR_PAD_LEFT),
                'jabatan' => $validated['role'],
                'divisi' => $validated['divisi'] ?? 'Divisi Layanan Pemustaka',
                'no_telepon' => $validated['no_telepon'] ?? '0812-0000-0000',
            ]);

            $this->recordActivity('Penjaga', 'Tambah', 'menambahkan akun penjaga baru', "{$user->name} ({$user->username})");

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Akun penjaga \"{$user->name}\" berhasil disimpan ke database.",
                'data' => [
                    'id' => $penjaga->id,
                    'nama' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $penjaga->jabatan,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('PenjagaController store failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan akun penjaga. Silakan periksa kembali isian Anda.',
            ], 500);
        }
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'new_password' => 'required|string|min:6',
        ]);

        $user = User::where('username', $validated['username'])
            ->where('role', 'penjaga')
            ->firstOrFail();
        $user->update(['password' => Hash::make($validated['new_password'])]);

        $this->recordActivity('Penjaga', 'Ubah', 'mereset kata sandi akun penjaga', $user->username);

        return response()->json([
            'success' => true,
            'message' => "Kata sandi untuk {$user->name} ({$user->username}) berhasil diperbarui di database.",
        ]);
    }
}
