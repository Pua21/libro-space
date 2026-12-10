<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Pengarang;
use App\Models\Penerbit;
use App\Models\Rak;

class BukuController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $bukuQuery = Buku::with(['kategori', 'pengarang', 'penerbit', 'rak'])->orderByDesc('id');

        $search = $request->query('search');
        $selectedKategori = $request->query('kategori');
        $selectedStatus = $request->query('status');

        if ($search) {
            $term = strtolower($search);
            $bukuQuery->where(function ($q) use ($term) {
                $q->where('judul', 'like', "%{$term}%")
                  ->orWhere('kode_buku', 'like', "%{$term}%")
                  ->orWhere('isbn', 'like', "%{$term}%")
                  ->orWhereHas('pengarang', function ($qp) use ($term) {
                      $qp->where('nama_pengarang', 'like', "%{$term}%");
                  });
            });
        }

        if ($selectedKategori && $selectedKategori !== 'Semua Kategori') {
            $bukuQuery->whereHas('kategori', function ($q) use ($selectedKategori) {
                $q->where('nama_kategori', $selectedKategori);
            });
        }

        if ($selectedStatus && $selectedStatus !== 'Semua Status') {
            $bukuQuery->where('status', strtolower($selectedStatus));
        }

        $bukuCollection = $bukuQuery->get();

        $buku = $bukuCollection->map(function ($item) {
            $statusType = match (strtolower($item->status)) {
                'tersedia' => 'success',
                'dipinjam' => 'warning',
                'rusak', 'hilang' => 'danger',
                default => 'info',
            };

            return [
                'id' => $item->id,
                'cover' => $item->cover_image ?: 'images/book-laskar-pelangi.png',
                'kode' => $item->kode_buku,
                'isbn' => $item->isbn,
                'judul' => $item->judul,
                'pengarang' => $item->pengarang->nama_pengarang ?? '-',
                'penerbit' => $item->penerbit->nama_penerbit ?? '-',
                'kategori' => $item->kategori->nama_kategori ?? '-',
                'rak' => $item->rak->kode_rak ?? '-',
                'lokasi_rak' => $item->rak->nama_rak ?? '-',
                'stok' => $item->stok_tersedia,
                'total_stok' => $item->total_stok,
                'status' => ucfirst($item->status),
                'status_type' => $statusType,
            ];
        })->toArray();

        $kategoriDb = Kategori::orderBy('nama_kategori')->pluck('nama_kategori')->toArray();
        $kategoriList = array_merge(['Semua Kategori'], $kategoriDb ?: ['Novel', 'Sastra', 'Pengembangan Diri', 'Fiksi Sejarah']);
        $statusList = ['Semua Status', 'Tersedia', 'Dipinjam', 'Rusak', 'Hilang'];

        $totalBukuCount = Buku::count();
        $totalBuku = number_format($totalBukuCount, 0, ',', '.');

        return view('buku.index', [
            'buku' => $buku,
            'kategoriList' => $kategoriList,
            'statusList' => $statusList,
            'kategoris' => Kategori::orderBy('nama_kategori')->get(),
            'pengarangs' => Pengarang::orderBy('nama_pengarang')->get(),
            'penerbits' => Penerbit::orderBy('nama_penerbit')->get(),
            'raks' => Rak::orderBy('kode_rak')->get(),
            'search' => $search,
            'selectedKategori' => $selectedKategori,
            'selectedStatus' => $selectedStatus,
            'totalBuku' => $totalBuku
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'kode_buku' => 'nullable|string|max:30|unique:buku,kode_buku',
            'isbn' => 'nullable|string|max:30|unique:buku,isbn',
            'pengarang' => 'required|string|max:150',
            'kategori' => 'required|string|max:100',
            'penerbit' => 'nullable|string|max:150',
            'rak' => 'required|string|max:100',
            'stok' => 'required|integer|min:0|max:9999',
            'tahun_terbit' => 'nullable|integer|min:1900|max:2100',
            'harga_asli' => 'nullable|numeric|min:0',
        ]);

        $kategori = Kategori::firstOrCreate(
            ['nama_kategori' => $validated['kategori']],
            ['kode_kategori' => 'KAT-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['kategori']), 0, 4)) . '-' . rand(10, 99)]
        );
        $pengarang = Pengarang::firstOrCreate(['nama_pengarang' => $validated['pengarang']]);
        $penerbitName = $validated['penerbit'] ?? 'Gramedia Pustaka Utama';
        $penerbit = Penerbit::firstOrCreate(['nama_penerbit' => $penerbitName]);
        $rak = Rak::where('kode_rak', $validated['rak'])->orWhere('nama_rak', $validated['rak'])->first();
        if (!$rak) {
            $rak = Rak::create([
                'kode_rak' => $validated['rak'],
                'nama_rak' => $validated['rak'],
                'lokasi' => 'Lantai 1'
            ]);
        }

        $nextNum = (Buku::max('id') ?? 0) + 1;
        $kode = !empty($validated['kode_buku']) ? $validated['kode_buku'] : ('BK-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT));
        while (empty($validated['kode_buku']) && Buku::where('kode_buku', $kode)->exists()) {
            $nextNum++;
            $kode = 'BK-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
        }
        $isbn = !empty($validated['isbn']) ? $validated['isbn'] : ('978-602-' . rand(100, 999) . '-' . rand(10, 99) . '-' . rand(0, 9));
        $stok = (int) $validated['stok'];

        $book = Buku::create([
            'kode_buku' => $kode,
            'isbn' => $isbn,
            'judul' => $validated['judul'],
            'kategori_id' => $kategori->id,
            'pengarang_id' => $pengarang->id,
            'penerbit_id' => $penerbit->id,
            'rak_id' => $rak->id,
            'tahun_terbit' => $validated['tahun_terbit'] ?? date('Y'),
            'cover_image' => 'images/book-laskar-pelangi.png',
            'harga_asli' => $validated['harga_asli'] ?? 95000,
            'total_stok' => $stok,
            'stok_tersedia' => $stok,
            'stok_dipinjam' => 0,
            'stok_rusak' => 0,
            'status' => $stok > 0 ? 'tersedia' : 'dipinjam',
        ]);

        $this->recordActivity('Data Buku', 'Tambah', 'menambahkan buku baru ke katalog', "\"{$book->judul}\" ({$book->kode_buku})");

        return response()->json([
            'success' => true,
            'message' => "Buku \"{$book->judul}\" berhasil disimpan ke database.",
            'data' => $book
        ]);
    }

    public function update(Request $request, $id)
    {
        $book = Buku::findOrFail($id);

        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'pengarang' => 'required|string|max:150',
            'kategori' => 'required|string|max:100',
            'rak' => 'required|string|max:100',
            'stok' => 'required|integer|min:0|max:9999',
            'status' => 'required|in:tersedia,dipinjam,rusak,hilang,Tersedia,Dipinjam,Rusak,Hilang',
        ]);

        $kategori = Kategori::firstOrCreate(
            ['nama_kategori' => $validated['kategori']],
            ['kode_kategori' => 'KAT-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['kategori']), 0, 4)) . '-' . rand(10, 99)]
        );
        $pengarang = Pengarang::firstOrCreate(['nama_pengarang' => $validated['pengarang']]);
        $rak = Rak::where('kode_rak', $validated['rak'])->orWhere('nama_rak', $validated['rak'])->first();
        if (!$rak) {
            $rak = Rak::create(['kode_rak' => $validated['rak'], 'nama_rak' => $validated['rak'], 'lokasi' => 'Lantai 1']);
        }

        $stok = (int) $validated['stok'];
        $book->update([
            'judul' => $validated['judul'],
            'kategori_id' => $kategori->id,
            'pengarang_id' => $pengarang->id,
            'rak_id' => $rak->id,
            'stok_tersedia' => $stok,
            'total_stok' => max($stok + $book->stok_dipinjam + $book->stok_rusak, $stok),
            'status' => strtolower($validated['status']),
        ]);

        $this->recordActivity('Data Buku', 'Ubah', 'memperbarui informasi koleksi buku', "\"{$book->judul}\" ({$book->kode_buku})");

        return response()->json([
            'success' => true,
            'message' => "Perubahan buku \"{$book->judul}\" berhasil disimpan.",
            'data' => $book
        ]);
    }

    public function destroy($id)
    {
        $book = Buku::findOrFail($id);
        if ($book->peminjaman()->whereIn('status', ['dipinjam', 'terlambat'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Buku masih memiliki transaksi peminjaman aktif dan tidak dapat dihapus.'
            ], 422);
        }

        $judul = $book->judul;
        $kode = $book->kode_buku;
        try {
            $book->delete();
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Buku memiliki riwayat transaksi di database sehingga tidak dapat dihapus permanen.'
            ], 422);
        }

        $this->recordActivity('Data Buku', 'Hapus', 'menghapus data buku dari katalog', "\"{$judul}\" ({$kode})");

        return response()->json([
            'success' => true,
            'message' => "Buku \"{$judul}\" berhasil dihapus."
        ]);
    }
}
