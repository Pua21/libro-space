<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\Anggota;
use App\Models\User;

class AnggotaController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $anggotaList = Anggota::with(['user', 'peminjaman', 'dendaPembayaran'])->orderByDesc('id')->get()->map(function ($a) {
            $pinjamAktif = $a->peminjaman->whereIn('status', ['dipinjam', 'terlambat'])->count();
            $tunggakan = $a->dendaPembayaran->where('status_bayar', 'tertunggak')->sum('total_tagihan');

            return [
                'db_id' => $a->id,
                'id' => $a->no_anggota,
                'nama' => $a->user->name ?? 'Anggota',
                'email' => $a->user->email ?? '-',
                'jurusan' => $a->jurusan_unit ?? 'Umum',
                'tipe' => ucfirst($a->tipe_anggota ?? 'mahasiswa'),
                'kontak' => $a->no_telepon,
                'alamat' => $a->alamat ?? '-',
                'status' => ucfirst($a->user->status ?? 'aktif'),
                'avatar' => $a->user->avatar ?? 'images/avatar-nabila.png',
                'total_pinjam' => $pinjamAktif,
                'status_denda' => $tunggakan > 0 ? ('Rp ' . number_format($tunggakan, 0, ',', '.')) : 'Tidak Ada (Lunas)',
                'tgl_registrasi' => $a->tgl_registrasi ? $a->tgl_registrasi->format('d M Y') : '-',
                'masa_berlaku' => $a->masa_berlaku ? $a->masa_berlaku->format('d M Y') : '-',
            ];
        })->toArray();

        $selectedAnggota = $anggotaList[0] ?? [
            'db_id' => 0,
            'id' => 'AGT-0001',
            'nama' => 'Belum Ada Anggota',
            'email' => '-',
            'jurusan' => '-',
            'kontak' => '-',
            'status' => 'Aktif',
            'avatar' => null,
            'total_pinjam' => 0,
            'status_denda' => 'Tidak Ada (Lunas)',
            'tgl_registrasi' => '-',
            'masa_berlaku' => '-',
        ];

        $totalCount = Anggota::count();
        $aktifCount = Anggota::whereHas('user', fn($q) => $q->where('status', 'aktif'))->count();
        $summary = [
            'total' => $totalCount,
            'total_growth' => 'Terdaftar di sistem',
            'aktif' => $aktifCount,
            'aktif_percent' => $totalCount > 0 ? round(($aktifCount / $totalCount) * 100) . '% dari total' : '0%'
        ];

        return view('anggota.index', compact('anggotaList', 'selectedAnggota', 'summary'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'no_anggota' => 'nullable|string|max:30|unique:anggota,no_anggota',
            'email' => 'required|email|max:100|unique:users,email',
            'jurusan' => 'required|string|max:100',
            'kontak' => 'required|string|max:20',
            'tipe_anggota' => 'nullable|in:mahasiswa,dosen,staf,umum',
            'alamat' => 'nullable|string|max:500',
            'password' => 'required|string|min:6',
        ]);

        DB::beginTransaction();
        try {
            $providedNo = $validated['no_anggota'] ?? null;
            $baseUsername = $providedNo ?: ('AGT-' . rand(1000, 9999));
            $username = $baseUsername;
            while (User::where('username', $username)->exists()) {
                $username = 'AGT-' . rand(1000, 9999);
            }

            $user = User::create([
                'name' => $validated['nama'],
                'username' => $username,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'anggota',
                'avatar' => 'images/avatar-nabila.png',
                'status' => 'aktif',
            ]);

            $noAnggota = $providedNo ?: ('AGT-' . str_pad($user->id, 4, '0', STR_PAD_LEFT));
            if (Anggota::where('no_anggota', $noAnggota)->exists()) {
                $noAnggota = $username;
            }

            $anggota = Anggota::create([
                'user_id' => $user->id,
                'no_anggota' => $noAnggota,
                'tipe_anggota' => $validated['tipe_anggota'] ?? 'mahasiswa',
                'jurusan_unit' => $validated['jurusan'],
                'no_telepon' => $validated['kontak'],
                'alamat' => $validated['alamat'] ?? null,
                'tgl_registrasi' => now()->toDateString(),
                'masa_berlaku' => now()->addYear()->toDateString(),
                'barcode' => 'BAR-' . $noAnggota,
            ]);

            $this->recordActivity('Data Anggota', 'Tambah', 'mendaftarkan anggota baru', "{$user->name} ({$noAnggota})");

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Anggota \"{$user->name}\" ({$noAnggota}) berhasil disimpan.",
                'data' => [
                    'db_id' => $anggota->id,
                    'id' => $anggota->no_anggota,
                    'nama' => $user->name,
                    'email' => $user->email,
                    'jurusan' => $anggota->jurusan_unit,
                    'kontak' => $anggota->no_telepon,
                    'status' => 'Aktif',
                    'tgl_registrasi' => $anggota->tgl_registrasi->format('d M Y'),
                    'masa_berlaku' => $anggota->masa_berlaku->format('d M Y'),
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('AnggotaController store failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data anggota. Silakan periksa kembali isian Anda.'
            ], 500);
        }
    }

    public function toggleStatus($id)
    {
        $anggota = Anggota::with('user')->where('id', $id)->orWhere('no_anggota', $id)->firstOrFail();
        $user = $anggota->user;
        $newStatus = $user->status === 'aktif' ? 'nonaktif' : 'aktif';
        $user->update(['status' => $newStatus]);

        $this->recordActivity('Data Anggota', 'Ubah', "mengubah status anggota menjadi [{$newStatus}]", "{$user->name} ({$anggota->no_anggota})");

        return response()->json([
            'success' => true,
            'message' => "Status {$user->name} berhasil diubah menjadi " . ucfirst($newStatus) . '.',
            'status' => ucfirst($newStatus),
        ]);
    }
}
