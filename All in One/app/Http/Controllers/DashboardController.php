<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Buku;
use App\Models\Anggota;
use App\Models\Penjaga;
use App\Models\Peminjaman;

class DashboardController extends Controller
{
    public function index()
    {
        $totalBuku = Buku::count();
        $totalEksemplar = (int) Buku::sum('total_stok');
        $totalAnggota = Anggota::count();
        $totalPenjaga = Penjaga::count();
        $dipinjamCount = Peminjaman::where('status', 'dipinjam')->count();
        $terlambatCount = Peminjaman::where('status', 'terlambat')->count();
        $totalPeminjaman = Peminjaman::count();
        $tepatWaktuCount = Peminjaman::where('status', 'kembali')->count();
        $tingkatKembali = $totalPeminjaman > 0 ? round((($tepatWaktuCount) / $totalPeminjaman) * 100, 1) : 100;

        $stats = [
            'total_buku' => [
                'val' => number_format($totalBuku, 0, ',', '.'),
                'change' => "+{$totalEksemplar}",
                'desc' => "{$totalEksemplar} total eksemplar"
            ],
            'total_anggota' => [
                'val' => number_format($totalAnggota, 0, ',', '.'),
                'change' => '+Aktif',
                'desc' => 'Terdaftar di database'
            ],
            'total_penjaga' => [
                'val' => number_format($totalPenjaga, 0, ',', '.'),
                'status' => 'Standby',
                'desc' => "{$totalPenjaga} penjaga terdaftar"
            ],
            'buku_dipinjam' => [
                'val' => number_format($dipinjamCount, 0, ',', '.'),
                'status' => 'Aktif',
                'desc' => 'Sirkulasi beroperasi lancar'
            ],
            'buku_terlambat' => [
                'val' => number_format($terlambatCount, 0, ',', '.'),
                'badge' => $terlambatCount > 0 ? 'Perlu Tindakan' : 'Aman',
                'desc' => $terlambatCount > 0 ? 'Kenaikan denda akumulatif' : 'Tidak ada keterlambatan'
            ]
        ];

        $chart_summary = [
            'rata_rata' => max(1, (int) round($totalPeminjaman / 12)) . ' buku',
            'puncak' => $totalPeminjaman . ' transaksi',
            'tingkat_kembali' => "{$tingkatKembali}% selesai"
        ];

        $monthExpr = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', tgl_pinjam) AS INTEGER)"
            : 'MONTH(tgl_pinjam)';

        $monthlyRaw = Peminjaman::whereYear('tgl_pinjam', 2026)
            ->selectRaw("{$monthExpr} as bulan, COUNT(*) as total")
            ->groupBy('bulan')
            ->pluck('total', 'bulan')
            ->toArray();

        $monthlyCounts2026 = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyCounts2026[] = (int) ($monthlyRaw[$m] ?? 0);
        }

        $monthlyReturnedRaw = Peminjaman::whereYear('tgl_pinjam', 2026)
            ->where('status', 'kembali')
            ->selectRaw("{$monthExpr} as bulan, COUNT(*) as total")
            ->groupBy('bulan')
            ->pluck('total', 'bulan')
            ->toArray();

        $monthlyReturned2026 = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyReturned2026[] = (int) ($monthlyReturnedRaw[$m] ?? 0);
        }

        $populerDb = Buku::with('pengarang')
            ->withCount('peminjaman')
            ->orderByDesc('peminjaman_count')
            ->take(5)
            ->get();

        $maxPinjam = max(1, (int) ($populerDb->max('peminjaman_count') ?? 1));
        $buku_populer = $populerDb->values()->map(function ($b, $idx) use ($maxPinjam) {
            $cnt = (int) $b->peminjaman_count;
            return [
                'rank' => $idx + 1,
                'judul' => $b->judul,
                'pengarang' => $b->pengarang->nama_pengarang ?? '-',
                'cover' => $b->cover_image ?: 'images/book-laskar-pelangi.png',
                'count' => $cnt . 'x',
                'percent' => $cnt > 0 ? max(15, (int) round(($cnt / $maxPinjam) * 100)) : 15,
            ];
        })->toArray();

        $peminjaman_terbaru = Peminjaman::with(['anggota.user', 'buku.rak'])
            ->orderByDesc('created_at')
            ->take(6)
            ->get()
            ->map(function ($p) {
                $statusType = match ($p->status) {
                    'kembali' => 'success',
                    'dipinjam' => 'warning',
                    'terlambat' => 'danger',
                    default => 'info',
                };
                $isOverdue = $p->status === 'terlambat';
                return [
                    'id' => $p->id,
                    'anggota' => $p->anggota->user->name ?? 'Anggota',
                    'nim' => $p->anggota->no_anggota ?? 'AGT-0000',
                    'avatar' => $p->anggota->user->avatar ?? null,
                    'judul_buku' => $p->buku->judul ?? '-',
                    'kode_rak' => ($p->buku->rak->kode_rak ?? 'Rak') . ' • ' . ($p->buku->kode_buku ?? $p->kode_transaksi),
                    'tgl_pinjam' => $p->tgl_pinjam ? $p->tgl_pinjam->format('d M Y') : '-',
                    'jatuh_tempo' => $p->jatuh_tempo ? $p->jatuh_tempo->format('d M Y') : '-',
                    'is_overdue' => $isOverdue,
                    'status' => ucfirst($p->status),
                    'status_type' => $statusType
                ];
            })->toArray();

        return view('dashboard', compact('stats', 'chart_summary', 'buku_populer', 'peminjaman_terbaru', 'monthlyCounts2026', 'monthlyReturned2026'));
    }
}
