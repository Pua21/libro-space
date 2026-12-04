<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\Peminjaman;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\User;

class PeminjamanController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $all = Peminjaman::with(['anggota.user', 'buku', 'petugas'])->orderByDesc('id')->get();

        $counts = [
            'semua' => $all->count(),
            'dipinjam' => $all->where('status', 'dipinjam')->count(),
            'kembali' => $all->where('status', 'kembali')->count(),
            'terlambat' => $all->where('status', 'terlambat')->count(),
        ];

        $sirkulasiList = $all->map(function ($p) {
            $statusType = match ($p->status) {
                'kembali' => 'success',
                'dipinjam' => 'warning',
                'terlambat' => 'danger',
                default => 'info',
            };

            return [
                'id' => $p->id,
                'kode' => $p->kode_transaksi,
                'anggota' => $p->anggota->user->name ?? 'Anggota',
                'no_anggota' => $p->anggota->no_anggota ?? 'AGT-0000',
                'avatar' => $p->anggota->user->avatar ?? 'images/avatar-nabila.png',
                'judul' => $p->buku->judul ?? '-',
                'kode_buku' => $p->buku->kode_buku ?? '-',
                'cover' => $p->buku->cover_image ?: 'images/book-laskar-pelangi.png',
                'tgl_pinjam' => $p->tgl_pinjam ? $p->tgl_pinjam->format('d M Y') : '-',
                'tgl_pinjam_raw' => $p->tgl_pinjam ? $p->tgl_pinjam->format('Y-m-d') : date('Y-m-d'),
                'jatuh_tempo' => $p->jatuh_tempo ? $p->jatuh_tempo->format('d M Y') : '-',
                'jatuh_tempo_raw' => $p->jatuh_tempo ? $p->jatuh_tempo->format('Y-m-d') : date('Y-m-d', strtotime('+7 days')),
                'status' => ucfirst($p->status),
                'status_type' => $statusType,
                'petugas' => $p->petugas->name ?? 'Petugas',
                'keterangan' => $p->status === 'terlambat' ? '(lewat jatuh tempo)' : '',
            ];
        })->toArray();

        $first = $sirkulasiList[0] ?? null;
        $editorData = $first ? [
            'id' => $first['id'],
            'kode' => $first['kode'],
            'judul' => $first['judul'],
            'kode_buku' => $first['kode_buku'],
            'cover' => $first['cover'],
            'anggota' => $first['anggota'],
            'no_anggota' => $first['no_anggota'],
            'petugas' => $first['petugas'],
            'tgl_pinjam' => $first['tgl_pinjam_raw'],
            'jatuh_tempo_baru' => $first['jatuh_tempo_raw'],
            'status' => $first['status']
        ] : [
            'id' => 0,
            'kode' => '-',
            'judul' => 'Belum ada transaksi',
            'kode_buku' => '-',
            'cover' => 'images/book-bumi-manusia.png',
            'anggota' => '-',
            'no_anggota' => '-',
            'petugas' => '-',
            'tgl_pinjam' => date('Y-m-d'),
            'jatuh_tempo_baru' => date('Y-m-d', strtotime('+7 days')),
            'status' => 'Dipinjam'
        ];

        $anggotaOptions = Anggota::with('user')->get()->map(fn($a) => [
            'id' => $a->id,
            'no_anggota' => $a->no_anggota,
            'nama' => $a->user->name ?? $a->no_anggota,
        ]);

        $bukuOptions = Buku::where('stok_tersedia', '>', 0)->orderBy('judul')->get(['id', 'kode_buku', 'judul', 'stok_tersedia']);

        return view('peminjaman.index', compact('counts', 'sirkulasiList', 'editorData', 'anggotaOptions', 'bukuOptions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'anggota_id' => 'required|exists:anggota,id',
            'buku_id' => 'required|exists:buku,id',
            'tgl_pinjam' => 'required|date',
            'jatuh_tempo' => 'required|date|after_or_equal:tgl_pinjam',
            'catatan' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $buku = Buku::lockForUpdate()->findOrFail($validated['buku_id']);
            if ($buku->stok_tersedia < 1) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Stok buku \"{$buku->judul}\" sedang habis."
                ], 422);
            }

            $anggota = Anggota::with('user')->findOrFail($validated['anggota_id']);
            $petugasId = Auth::id() ?? session('authenticated_user.id') ?? User::whereIn('role', ['admin', 'petugas'])->value('id');
            $nextNum = (Peminjaman::max('id') ?? 0) + 1;
            $kode = 'PJ-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            while (Peminjaman::where('kode_transaksi', $kode)->exists()) {
                $nextNum++;
                $kode = 'PJ-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            }

            $pinjam = Peminjaman::create([
                'kode_transaksi' => $kode,
                'anggota_id' => $anggota->id,
                'buku_id' => $buku->id,
                'petugas_id' => $petugasId,
                'tgl_pinjam' => $validated['tgl_pinjam'],
                'jatuh_tempo' => $validated['jatuh_tempo'],
                'status' => 'dipinjam',
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $buku->decrement('stok_tersedia');
            $buku->increment('stok_dipinjam');
            if ($buku->stok_tersedia <= 0) {
                $buku->update(['status' => 'dipinjam']);
            }

            $this->recordActivity('Peminjaman', 'Tambah', 'mencatat transaksi peminjaman baru', "{$kode} ({$anggota->user->name} - {$buku->judul})");

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Peminjaman {$kode} berhasil dicatat dan stok buku diperbarui.",
                'data' => $pinjam
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mencatat peminjaman: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $pinjam = Peminjaman::where('id', $id)->orWhere('kode_transaksi', $id)->firstOrFail();

        $validated = $request->validate([
            'jatuh_tempo' => 'required|date',
            'status' => 'required|in:dipinjam,kembali,terlambat',
            'catatan' => 'nullable|string|max:500',
        ]);

        $pinjam->update([
            'jatuh_tempo' => $validated['jatuh_tempo'],
            'status' => $validated['status'],
            'catatan' => $validated['catatan'] ?? $pinjam->catatan,
        ]);

        $this->recordActivity('Peminjaman', 'Ubah', "memperbarui transaksi peminjaman {$pinjam->kode_transaksi}", "Status: {$validated['status']}");

        return response()->json([
            'success' => true,
            'message' => "Koreksi peminjaman {$pinjam->kode_transaksi} berhasil disimpan."
        ]);
    }
}
