<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Services\SirkulasiService;
use App\Models\Pengembalian;
use App\Models\Peminjaman;
use App\Models\DendaPembayaran;
use App\Models\PengaturanSistem;
use App\Models\User;

class PengembalianController extends Controller
{
    use LogsActivity;

    public function __construct(protected SirkulasiService $sirkulasi)
    {
    }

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
                'tgl_kembali_raw' => $pg->tgl_dikembalikan ? $pg->tgl_dikembalikan->format('Y-m-d') : '',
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

        try {
            $loan = Peminjaman::findOrFail($validated['peminjaman_id']);
            $result = $this->sirkulasi->processReturn(
                $loan,
                $validated['kondisi_buku'],
                Auth::id(),
                $validated['catatan_pemeriksaan'] ?? null
            );

            $pg = $result['pengembalian'];
            $totalDenda = $result['total_denda'];

            $this->recordActivity('Pengembalian', 'Tambah', "memproses pengembalian {$loan->kode_transaksi}", "{$pg->kode_pengembalian} (Denda: Rp " . number_format($totalDenda, 0, ',', '.') . ")");

            return response()->json([
                'success' => true,
                'message' => "Pengembalian {$pg->kode_pengembalian} berhasil dicatat." . ($totalDenda > 0 ? " Denda terbit: Rp " . number_format($totalDenda, 0, ',', '.') : '')
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Pengembalian store failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses pengembalian. Silakan coba lagi.'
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

        try {
            $paid = $this->sirkulasi->payFine($denda, (float) $validated['uang_diterima'], $validated['metode_bayar'] ?? 'tunai');
            $this->recordActivity('Denda', 'Ubah', 'menerima pelunasan denda', "{$paid->no_kuitansi} - Rp " . number_format($paid->total_tagihan, 0, ',', '.'));

            return response()->json([
                'success' => true,
                'message' => "Pembayaran denda {$paid->no_kuitansi} berhasil dilunasi! Kembalian: Rp " . number_format($paid->uang_kembalian, 0, ',', '.')
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }
}
