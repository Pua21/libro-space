<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Buku;
use App\Models\Anggota;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\DendaPembayaran;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'buku');

        $books = Buku::with(['kategori', 'pengarang', 'penerbit', 'rak'])->get();
        $members = Anggota::with(['user', 'peminjaman'])->get();
        $loans = Peminjaman::with(['anggota.user', 'buku', 'petugas'])->orderByDesc('id')->get();
        $returns = Pengembalian::with(['peminjaman.anggota.user', 'peminjaman.buku', 'petugas'])->orderByDesc('id')->get();
        $fines = DendaPembayaran::with(['anggota.user', 'petugas', 'pengembalian'])->orderByDesc('id')->get();

        $totalEksemplar = (int) $books->sum('total_stok');
        $tersedia = (int) $books->sum('stok_tersedia');
        $dipinjamBuku = (int) $books->sum('stok_dipinjam');

        $totalDenda = (int) $fines->sum('total_tagihan');
        $terbayarDenda = (int) $fines->where('status_bayar', 'lunas')->sum('total_tagihan');
        $tertunggakDenda = (int) $fines->where('status_bayar', 'tertunggak')->sum('total_tagihan');

        $reportDatasets = [
            'buku' => [
                'title' => 'Pratinjau: Rekapitulasi Inventaris & Koleksi Buku',
                'subtitle' => 'Menampilkan daftar judul buku, ketersediaan stok rak, dan riwayat sirkulasi',
                'statusLabel' => 'Ketersediaan Stok',
                'statusOptions' => ['Semua Status', 'Tersedia', 'Dipinjam Penuh'],
                'kategoriLabel' => 'Kategori Koleksi',
                'kategoriOptions' => array_merge(['Semua Kategori'], $books->pluck('kategori.nama_kategori')->filter()->unique()->values()->toArray()),
                'metrics' => [
                    ['label' => 'Total Judul Buku', 'val' => number_format($books->count(), 0, ',', '.'), 'icon' => 'bi-book', 'bg' => 'bg-blue-100', 'text' => 'text-blue-600'],
                    ['label' => 'Total Eksemplar', 'val' => number_format($totalEksemplar, 0, ',', '.'), 'icon' => 'bi-collection', 'bg' => 'bg-purple-100', 'text' => 'text-[#554fed]'],
                    ['label' => 'Tersedia di Rak', 'val' => number_format($tersedia, 0, ',', '.'), 'icon' => 'bi-check2-circle', 'bg' => 'bg-emerald-100', 'text' => 'text-[#10b981]'],
                    ['label' => 'Sedang Dipinjam', 'val' => number_format($dipinjamBuku, 0, ',', '.'), 'icon' => 'bi-arrow-repeat', 'bg' => 'bg-amber-100', 'text' => 'text-[#f59e0b]'],
                ],
                'headers' => ['Kode ISBN', 'Judul Buku', 'Penulis & Penerbit', 'Kategori', 'Lokasi Rak', 'Stok / Total', 'Status Koleksi'],
                'rows' => $books->map(fn($b) => [
                    'col1' => $b->isbn,
                    'col2' => $b->judul,
                    'col3' => ($b->pengarang->nama_pengarang ?? '-') . ' • ' . ($b->penerbit->nama_penerbit ?? '-'),
                    'col4' => $b->kategori->nama_kategori ?? '-',
                    'col5' => $b->rak->kode_rak ?? '-',
                    'col6' => "{$b->stok_tersedia} / {$b->total_stok} Eksemplar",
                    'status' => $b->stok_tersedia > 0 ? 'Tersedia' : 'Dipinjam Penuh',
                    'date_raw' => $b->created_at ? $b->created_at->format('Y-m-d') : '',
                ])->toArray(),
            ],
            'anggota' => [
                'title' => 'Pratinjau: Rekapitulasi Data Anggota Perpustakaan',
                'subtitle' => 'Menampilkan data keanggotaan mahasiswa, dosen, staf, dan masa aktif kartu',
                'statusLabel' => 'Status Keanggotaan',
                'statusOptions' => ['Semua Status', 'Aktif', 'Nonaktif'],
                'kategoriLabel' => 'Tipe Anggota',
                'kategoriOptions' => ['Semua Tipe', 'Mahasiswa', 'Dosen', 'Staf', 'Umum'],
                'metrics' => [
                    ['label' => 'Total Anggota', 'val' => number_format($members->count(), 0, ',', '.'), 'icon' => 'bi-people', 'bg' => 'bg-blue-100', 'text' => 'text-blue-600'],
                    ['label' => 'Anggota Aktif', 'val' => number_format($members->filter(fn($m) => ($m->user->status ?? '') === 'aktif')->count(), 0, ',', '.'), 'icon' => 'bi-person-check', 'bg' => 'bg-emerald-100', 'text' => 'text-[#10b981]'],
                    ['label' => 'Mahasiswa', 'val' => number_format($members->where('tipe_anggota', 'mahasiswa')->count(), 0, ',', '.'), 'icon' => 'bi-mortarboard', 'bg' => 'bg-purple-100', 'text' => 'text-[#554fed]'],
                    ['label' => 'Dosen & Staf', 'val' => number_format($members->whereIn('tipe_anggota', ['dosen', 'staf'])->count(), 0, ',', '.'), 'icon' => 'bi-person-badge', 'bg' => 'bg-amber-100', 'text' => 'text-[#f59e0b]'],
                ],
                'headers' => ['Nomor Anggota', 'Nama Lengkap', 'Tipe Keanggotaan', 'Kontak WhatsApp', 'Tgl Registrasi', 'Buku Dipinjam', 'Status'],
                'rows' => $members->map(fn($m) => [
                    'col1' => $m->no_anggota,
                    'col2' => $m->user->name ?? '-',
                    'col3' => ucfirst($m->tipe_anggota) . ($m->jurusan_unit ? " ({$m->jurusan_unit})" : ''),
                    'col4' => $m->no_telepon,
                    'col5' => $m->tgl_registrasi ? $m->tgl_registrasi->format('d M Y') : '-',
                    'col6' => $m->peminjaman->whereIn('status', ['dipinjam', 'terlambat'])->count() . ' Buku Aktif',
                    'status' => ucfirst($m->user->status ?? 'aktif'),
                    'date_raw' => $m->tgl_registrasi ? $m->tgl_registrasi->format('Y-m-d') : '',
                ])->toArray(),
            ],
            'peminjaman' => [
                'title' => 'Pratinjau: Rekapitulasi Peminjaman Buku',
                'subtitle' => 'Menampilkan seluruh catatan riwayat transaksi aktif dan terselesaikan',
                'statusLabel' => 'Status Peminjaman',
                'statusOptions' => ['Semua Status', 'Dipinjam', 'Kembali', 'Terlambat'],
                'kategoriLabel' => 'Tampilan Data',
                'kategoriOptions' => ['Semua Transaksi'],
                'metrics' => [
                    ['label' => 'Total Transaksi', 'val' => number_format($loans->count(), 0, ',', '.'), 'icon' => 'bi-journal-check', 'bg' => 'bg-blue-100', 'text' => 'text-blue-600'],
                    ['label' => 'Dipinjam', 'val' => number_format($loans->where('status', 'dipinjam')->count(), 0, ',', '.'), 'icon' => 'bi-book', 'bg' => 'bg-amber-100', 'text' => 'text-[#f59e0b]'],
                    ['label' => 'Kembali', 'val' => number_format($loans->where('status', 'kembali')->count(), 0, ',', '.'), 'icon' => 'bi-check-circle', 'bg' => 'bg-emerald-100', 'text' => 'text-[#10b981]'],
                    ['label' => 'Terlambat', 'val' => number_format($loans->where('status', 'terlambat')->count(), 0, ',', '.'), 'icon' => 'bi-exclamation-triangle', 'bg' => 'bg-rose-100', 'text' => 'text-[#ef4444]'],
                ],
                'headers' => ['Kode Transaksi', 'Anggota', 'Buku Dipinjam', 'Tgl Pinjam', 'Jatuh Tempo', 'Status Sirkulasi', 'Penjaga'],
                'rows' => $loans->map(function ($l) {
                    $nama = $l->anggota->user->name ?? '-';
                    $words = preg_split("/\s+/", trim($nama));
                    $ini = '';
                    foreach (array_slice($words, 0, 2) as $w) { $ini .= mb_strtoupper(mb_substr($w, 0, 1)); }
                    return [
                        'kode' => $l->kode_transaksi,
                        'inisial' => $ini ?: 'U',
                        'anggota' => $nama,
                        'no' => $l->anggota->no_anggota ?? '-',
                        'buku' => $l->buku->judul ?? '-',
                        'tgl_p' => $l->tgl_pinjam ? $l->tgl_pinjam->format('d M Y') : '-',
                        'tgl_k' => $l->jatuh_tempo ? $l->jatuh_tempo->format('d M Y') : '-',
                        'is_late' => $l->status === 'terlambat',
                        'status' => $l->status === 'kembali' ? 'Selesai' : ucfirst($l->status),
                        'petugas' => $l->petugas->name ?? '-',
                        'cat' => $l->buku->kategori->nama_kategori ?? 'Umum',
                        'date_raw' => $l->tgl_pinjam ? $l->tgl_pinjam->format('Y-m-d') : '',
                    ];
                })->toArray(),
            ],
            'pengembalian' => [
                'title' => 'Pratinjau: Rekapitulasi Pengembalian Buku',
                'subtitle' => 'Menampilkan transaksi pengembalian, pengecekan fisik buku, dan ketepatan waktu',
                'statusLabel' => 'Kondisi Fisik Buku',
                'statusOptions' => ['Semua Kondisi', 'Baik', 'Rusak Ringan', 'Hilang'],
                'kategoriLabel' => 'Status Keterlambatan',
                'kategoriOptions' => ['Semua Status'],
                'metrics' => [
                    ['label' => 'Total Pengembalian', 'val' => number_format($returns->count(), 0, ',', '.'), 'icon' => 'bi-box-arrow-in-down-left', 'bg' => 'bg-blue-100', 'text' => 'text-blue-600'],
                    ['label' => 'Kondisi Baik', 'val' => number_format($returns->where('kondisi_buku', 'baik')->count(), 0, ',', '.'), 'icon' => 'bi-shield-check', 'bg' => 'bg-emerald-100', 'text' => 'text-[#10b981]'],
                    ['label' => 'Rusak Ringan/Berat', 'val' => number_format($returns->whereIn('kondisi_buku', ['rusak_ringan', 'rusak_berat'])->count(), 0, ',', '.'), 'icon' => 'bi-wrench-adjustable', 'bg' => 'bg-amber-100', 'text' => 'text-[#f59e0b]'],
                    ['label' => 'Buku Hilang', 'val' => number_format($returns->where('kondisi_buku', 'hilang')->count(), 0, ',', '.'), 'icon' => 'bi-exclamation-octagon', 'bg' => 'bg-rose-100', 'text' => 'text-[#ef4444]'],
                ],
                'headers' => ['Kode Kembali', 'Peminjam', 'Judul Buku', 'Tgl Dikembalikan', 'Kondisi Fisik', 'Denda Terbit', 'Petugas Pemeriksa'],
                'rows' => $returns->map(fn($r) => [
                    'col1' => $r->kode_pengembalian,
                    'col2' => $r->peminjaman->anggota->user->name ?? '-',
                    'col3' => $r->peminjaman->buku->judul ?? '-',
                    'col4' => $r->tgl_dikembalikan ? $r->tgl_dikembalikan->format('d M Y') : '-',
                    'col5' => ucfirst(str_replace('_', ' ', $r->kondisi_buku)),
                    'col6' => 'Rp ' . number_format($r->total_denda, 0, ',', '.'),
                    'status' => ucfirst(str_replace('_', ' ', $r->kondisi_buku)),
                    'date_raw' => $r->tgl_dikembalikan ? $r->tgl_dikembalikan->format('Y-m-d') : '',
                ])->toArray(),
            ],
            'denda' => [
                'title' => 'Pratinjau: Rekapitulasi Kas & Pembayaran Denda',
                'subtitle' => 'Menampilkan buku kas penerimaan denda keterlambatan, kerusakan, dan penggantian buku',
                'statusLabel' => 'Status Pelunasan',
                'statusOptions' => ['Semua Status', 'Lunas', 'Tertunggak'],
                'kategoriLabel' => 'Metode Pembayaran',
                'kategoriOptions' => ['Semua Metode', 'Tunai', 'Qris Dinamis', 'Transfer'],
                'metrics' => [
                    ['label' => 'Total Kas Denda', 'val' => 'Rp ' . number_format($totalDenda, 0, ',', '.'), 'icon' => 'bi-wallet2', 'bg' => 'bg-purple-100', 'text' => 'text-[#554fed]'],
                    ['label' => 'Denda Terbayar', 'val' => 'Rp ' . number_format($terbayarDenda, 0, ',', '.'), 'icon' => 'bi-cash-coin', 'bg' => 'bg-emerald-100', 'text' => 'text-[#10b981]'],
                    ['label' => 'Denda Tertunggak', 'val' => 'Rp ' . number_format($tertunggakDenda, 0, ',', '.'), 'icon' => 'bi-hourglass-split', 'bg' => 'bg-amber-100', 'text' => 'text-[#f59e0b]'],
                    ['label' => 'Total Pelanggaran', 'val' => $fines->count() . ' Kasus', 'icon' => 'bi-receipt', 'bg' => 'bg-rose-100', 'text' => 'text-[#ef4444]'],
                ],
                'headers' => ['No Kuitansi', 'Anggota', 'Kode Kembali', 'Nominal Denda', 'Metode Bayar', 'Status Pelunasan', 'Petugas Kasir'],
                'rows' => $fines->map(fn($f) => [
                    'col1' => $f->no_kuitansi,
                    'col2' => $f->anggota->user->name ?? '-',
                    'col3' => $f->pengembalian->kode_pengembalian ?? '-',
                    'col4' => 'Rp ' . number_format($f->total_tagihan, 0, ',', '.'),
                    'col5' => ucfirst(str_replace('_', ' ', $f->metode_bayar ?? 'tunai')),
                    'col6' => ucfirst($f->status_bayar),
                    'status' => ucfirst($f->status_bayar),
                    'date_raw' => $f->created_at ? $f->created_at->format('Y-m-d') : '',
                ])->toArray(),
            ],
        ];

        return view('laporan.index', compact('activeTab', 'reportDatasets'));
    }
}
