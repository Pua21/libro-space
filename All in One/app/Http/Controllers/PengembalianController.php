<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\Pengembalian;
use App\Models\Peminjaman;
use App\Models\DendaPembayaran;
use App\Models\PengaturanSistem;
use App\Models\User;

class PengembalianController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $allPengembalian = Pengembalian::with(['peminjaman.anggota.user', 'peminjaman.buku', 'petugas', 'dendaPembayaran'])
            ->orderByDesc('id')
            ->get();

        $totalDendaVal = $allPengembalian->sum('total_denda');
        $lunasVal = DendaPembayaran::where('status_bayar', 'lunas')->sum('total_tagihan');
        $belumBayarVal = DendaPembayaran::where('status_bayar', 'tertunggak')->sum('total_tagihan');
        $menunggakCount = DendaPembayaran::where('status_bayar', 'tertunggak')->count();
        $lunasCount = DendaPembayaran::where('status_bayar', 'lunas')->count();

        $stats = [
            'total_denda' => 'Rp ' . number_format($totalDendaVal, 0, ',', '.'),
            'total_change' => $allPengembalian->count() . ' total pengembalian tercatat',
            'belum_bayar' => 'Rp ' . number_format($belumBayarVal, 0, ',', '.'),
            'menunggak' => $menunggakCount . ' Tagihan Tertunggak',
            'denda_lunas' => 'Rp ' . number_format($lunasVal, 0, ',', '.'),
            'lunas_transaksi' => $lunasCount . ' Transaksi Lunas'
        ];

        $pengembalianList = $allPengembalian->map(function ($pg) {
            $isPaid = $pg->dendaPembayaran && $pg->dendaPembayaran->status_bayar === 'lunas';
            $statusBayar = $pg->total_denda > 0 ? ($isPaid ? 'Lunas' : 'Belum Bayar') : 'Lunas';
            $action = $pg->total_denda > 0 ? ($isPaid ? 'kuitansi' : 'lunasi') : 'view';

            return [
                'id' => $pg->id,
                'kode' => $pg->kode_pengembalian,
                'anggota' => $pg->peminjaman->anggota->user->name ?? 'Anggota',
                'no_anggota' => $pg->peminjaman->anggota->no_anggota ?? 'AGT-0000',
                'avatar' => $pg->peminjaman->anggota->user->avatar ?? 'images/avatar-dimas.png',
                'buku' => $pg->peminjaman->buku->judul ?? '-',
                'cover' => $pg->peminjaman->buku->cover_image ?: 'images/book-bumi-manusia.png',
                'tgl_kembali' => $pg->tgl_dikembalikan ? $pg->tgl_dikembalikan->format('d M Y') : '-',
                'keterlambatan' => $pg->hari_terlambat > 0 ? "{$pg->hari_terlambat} hari terlambat" : 'Tepat Waktu (0 hari)',
                'kondisi' => ucfirst(str_replace('_', ' ', $pg->kondisi_buku)),
                'nominal' => 'Rp ' . number_format($pg->total_denda, 0, ',', '.'),
                'nominal_raw' => (int) $pg->total_denda,
                'keterangan_biaya' => $pg->denda_kondisi > 0 ? 'Telat + Kondisi' : '',
                'status_bayar' => $statusBayar,
                'action' => $action
            ];
        })->toArray();

        $firstUnpaid = collect($pengembalianList)->firstWhere('status_bayar', 'Belum Bayar') ?? ($pengembalianList[0] ?? null);
        $paymentQuick = $firstUnpaid ? [
            'kode' => $firstUnpaid['kode'],
            'inisial' => strtoupper(substr($firstUnpaid['anggota'], 0, 2)),
            'anggota' => $firstUnpaid['anggota'],
            'keterangan' => $firstUnpaid['keterlambatan'] . ' (' . $firstUnpaid['buku'] . ')',
            'tarif_denda' => $firstUnpaid['nominal'],
            'biaya_admin' => 'Gratis',
            'total' => $firstUnpaid['nominal'],
            'uang_diterima' => number_format($firstUnpaid['nominal_raw'], 0, ',', '.'),
            'kembalian' => 'Rp 0'
        ] : [
            'kode' => '-',
            'inisial' => 'OK',
            'anggota' => 'Tidak Ada Tunggakan',
            'keterangan' => 'Semua denda sudah lunas',
            'tarif_denda' => 'Rp 0',
            'biaya_admin' => 'Gratis',
            'total' => 'Rp 0',
            'uang_diterima' => '0',
            'kembalian' => 'Rp 0'
        ];

        $activeLoans = Peminjaman::with(['anggota.user', 'buku'])
            ->whereIn('status', ['dipinjam', 'terlambat'])
            ->orderBy('jatuh_tempo')
            ->get()
            ->map(function ($loan) {
                $lateDays = max(0, Carbon::parse($loan->jatuh_tempo)->startOfDay()->diffInDays(Carbon::today(), false));
                return [
                    'id' => $loan->id,
                    'kode' => $loan->kode_transaksi,
                    'anggota' => $loan->anggota->user->name ?? 'Anggota',
                    'judul' => $loan->buku->judul ?? '-',
                    'hari_terlambat' => $lateDays,
                ];
            });

        return view('pengembalian.index', compact('stats', 'pengembalianList', 'paymentQuick', 'activeLoans'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'peminjaman_id' => 'required|exists:peminjaman,id',
            'kondisi_buku' => 'required|in:baik,rusak_ringan,rusak_berat,hilang',
            'catatan_pemeriksaan' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $loan = Peminjaman::with(['buku', 'anggota.user'])->lockForUpdate()->findOrFail($validated['peminjaman_id']);
            if ($loan->status === 'kembali' || Pengembalian::where('peminjaman_id', $loan->id)->exists()) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Transaksi peminjaman ini sudah dikembalikan sebelumnya.'
                ], 422);
            }

            $today = Carbon::today();
            $due = Carbon::parse($loan->jatuh_tempo)->startOfDay();
            $lateDays = max(0, $due->diffInDays($today, false));

            $dendaHarian = (int) PengaturanSistem::getVal('denda_harian', 1000);
            $dendaRusakRingan = (int) PengaturanSistem::getVal('denda_rusak_ringan', 50000);
            $dendaHilang = (int) PengaturanSistem::getVal('denda_hilang', 100000);

            $dendaTerlambat = $lateDays * $dendaHarian;
            $dendaKondisi = match ($validated['kondisi_buku']) {
                'rusak_ringan' => $dendaRusakRingan,
                'rusak_berat' => $dendaRusakRingan,
                'hilang' => $dendaHilang,
                default => 0,
            };
            $totalDenda = $dendaTerlambat + $dendaKondisi;

            $petugasId = Auth::id() ?? session('authenticated_user.id') ?? User::whereIn('role', ['admin', 'petugas'])->value('id');
            $nextNum = (Pengembalian::max('id') ?? 0) + 1;
            $kodeKembali = 'PG-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            while (Pengembalian::where('kode_pengembalian', $kodeKembali)->exists()) {
                $nextNum++;
                $kodeKembali = 'PG-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            }

            $pengembalian = Pengembalian::create([
                'kode_pengembalian' => $kodeKembali,
                'peminjaman_id' => $loan->id,
                'petugas_id' => $petugasId,
                'tgl_dikembalikan' => $today->toDateString(),
                'hari_terlambat' => $lateDays,
                'kondisi_buku' => $validated['kondisi_buku'],
                'denda_terlambat' => $dendaTerlambat,
                'denda_kondisi' => $dendaKondisi,
                'total_denda' => $totalDenda,
                'catatan_pemeriksaan' => $validated['catatan_pemeriksaan'] ?? null,
            ]);

            $loan->update([
                'status' => 'kembali',
                'tgl_kembali_aktual' => $today->toDateString(),
            ]);

            if ($loan->buku) {
                $loan->buku->decrement('stok_dipinjam');
                if ($validated['kondisi_buku'] === 'baik') {
                    $loan->buku->increment('stok_tersedia');
                    $loan->buku->update(['status' => 'tersedia']);
                } else {
                    $loan->buku->increment('stok_rusak');
                }
            }

            if ($totalDenda > 0) {
                $dendaNum = (DendaPembayaran::max('id') ?? 0) + 1;
                DendaPembayaran::create([
                    'no_kuitansi' => 'DND-' . date('Y') . '-' . str_pad($dendaNum, 3, '0', STR_PAD_LEFT),
                    'pengembalian_id' => $pengembalian->id,
                    'anggota_id' => $loan->anggota_id,
                    'petugas_id' => $petugasId,
                    'total_tagihan' => $totalDenda,
                    'status_bayar' => 'tertunggak',
                ]);
            }

            $this->recordActivity('Pengembalian', 'Tambah', "memproses pengembalian {$loan->kode_transaksi}", "{$kodeKembali} (Denda: Rp " . number_format($totalDenda, 0, ',', '.') . ")");

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Pengembalian {$kodeKembali} berhasil dicatat." . ($totalDenda > 0 ? " Denda terbit: Rp " . number_format($totalDenda, 0, ',', '.') : '')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses pengembalian: ' . $e->getMessage()
            ], 500);
        }
    }

    public function payFine(Request $request)
    {
        $validated = $request->validate([
            'kode_pengembalian' => 'required|string',
            'uang_diterima' => 'required|numeric|min:0',
            'metode_bayar' => 'nullable|in:tunai,qris_dinamis,transfer',
        ]);

        $pg = Pengembalian::with('dendaPembayaran', 'peminjaman.anggota.user')
            ->where('kode_pengembalian', $validated['kode_pengembalian'])
            ->firstOrFail();

        $denda = $pg->dendaPembayaran;
        if (!$denda) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi ini tidak memiliki tagihan denda.'
            ], 422);
        }

        if ($validated['uang_diterima'] < $denda->total_tagihan) {
            return response()->json([
                'success' => false,
                'message' => 'Uang diterima kurang dari total tagihan denda.'
            ], 422);
        }

        $kembalian = $validated['uang_diterima'] - $denda->total_tagihan;
        $denda->update([
            'uang_diterima' => $validated['uang_diterima'],
            'uang_kembalian' => $kembalian,
            'metode_bayar' => $validated['metode_bayar'] ?? 'tunai',
            'status_bayar' => 'lunas',
            'tgl_bayar' => now(),
        ]);

        $this->recordActivity('Denda', 'Ubah', 'menerima pelunasan denda', "{$denda->no_kuitansi} - Rp " . number_format($denda->total_tagihan, 0, ',', '.'));

        return response()->json([
            'success' => true,
            'message' => "Pembayaran denda {$denda->no_kuitansi} berhasil dilunasi! Kembalian: Rp " . number_format($kembalian, 0, ',', '.')
        ]);
    }
}
