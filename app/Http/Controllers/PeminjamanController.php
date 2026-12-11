<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Services\SirkulasiService;
use App\Models\Peminjaman;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\User;

class PeminjamanController extends Controller
{
    use LogsActivity;

    public function __construct(protected SirkulasiService $sirkulasi)
    {
    }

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
                'petugas' => $p->petugas->name ?? 'Penjaga',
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

        try {
            $anggota = Anggota::with('user')->findOrFail($validated['anggota_id']);
            $buku = Buku::findOrFail($validated['buku_id']);
            $staffId = Auth::id();

            $created = $this->sirkulasi->createLoans(
                $anggota,
                [$buku->id],
                $staffId,
                $validated['tgl_pinjam'],
                $validated['jatuh_tempo'],
                $validated['catatan'] ?? null
            );
            $pinjam = $created[0];

            $this->recordActivity('Peminjaman', 'Tambah', 'mencatat transaksi peminjaman baru', "{$pinjam->kode_transaksi} ({$anggota->user->name} - {$buku->judul})");

            return response()->json([
                'success' => true,
                'message' => "Peminjaman {$pinjam->kode_transaksi} berhasil dicatat dan stok buku diperbarui.",
                'data' => $pinjam
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Admin Peminjaman store failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal mencatat peminjaman. Silakan coba lagi.'
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $pinjam = Peminjaman::with('buku')->where('id', $id)->orWhere('kode_transaksi', $id)->firstOrFail();

        $validated = $request->validate([
            'jatuh_tempo' => 'required|date',
            'status' => 'required|in:dipinjam,kembali,terlambat',
            'catatan' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($pinjam, $validated) {
            $wasActive = in_array($pinjam->status, ['dipinjam', 'terlambat'], true);
            $becomingReturned = $validated['status'] === 'kembali';

            $updateData = [
                'jatuh_tempo' => $validated['jatuh_tempo'],
                'status' => $validated['status'],
                'catatan' => $validated['catatan'] ?? $pinjam->catatan,
            ];
            if ($wasActive && $becomingReturned && !$pinjam->tgl_kembali_aktual) {
                $updateData['tgl_kembali_aktual'] = now()->toDateString();
            }

            $pinjam->update($updateData);

            if ($wasActive && $becomingReturned && $pinjam->buku) {
                $buku = Buku::lockForUpdate()->find($pinjam->buku_id);
                if ($buku) {
                    if ($buku->stok_dipinjam > 0) {
                        $buku->decrement('stok_dipinjam');
                    }
                    $buku->increment('stok_tersedia');
                    $buku->update(['status' => 'tersedia']);
                }
            }
        });

        $this->recordActivity('Peminjaman', 'Ubah', "memperbarui transaksi peminjaman {$pinjam->kode_transaksi}", "Status: {$validated['status']}");

        return response()->json([
            'success' => true,
            'message' => "Koreksi peminjaman {$pinjam->kode_transaksi} berhasil disimpan."
        ]);
    }
}
