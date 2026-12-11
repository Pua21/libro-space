<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\Kategori;
use App\Models\Pengarang;
use App\Models\Penerbit;
use App\Models\Rak;

class MasterController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'kategori');

        $kategori = Kategori::withCount('buku')->get()->map(function ($k, $idx) {
            return [
                'id' => $k->id,
                'no' => str_pad($idx + 1, 2, '0', STR_PAD_LEFT),
                'nama' => $k->nama_kategori,
                'jumlah' => $k->buku_count . ' Buku',
            ];
        })->toArray();

        $pengarang = Pengarang::withCount('buku')->get()->map(function ($p, $idx) {
            return [
                'id' => $p->id,
                'no' => str_pad($idx + 1, 2, '0', STR_PAD_LEFT),
                'nama' => $p->nama_pengarang,
                'jumlah' => $p->buku_count . ' Buku',
            ];
        })->toArray();

        $penerbit = Penerbit::withCount('buku')->get()->map(function ($pb, $idx) {
            return [
                'id' => $pb->id,
                'no' => str_pad($idx + 1, 2, '0', STR_PAD_LEFT),
                'nama' => $pb->nama_penerbit,
                'jumlah' => $pb->buku_count . ' Buku',
            ];
        })->toArray();

        $rak = Rak::withCount('buku')->get()->map(function ($r, $idx) {
            return [
                'id' => $r->id,
                'no' => str_pad($idx + 1, 2, '0', STR_PAD_LEFT),
                'nama' => $r->nama_rak,
                'jumlah' => $r->buku_count . ' Buku',
            ];
        })->toArray();

        $tabMap = [
            'kategori' => $kategori,
            'pengarang' => $pengarang,
            'penerbit' => $penerbit,
            'rak' => $rak,
        ];
        $totalItems = count($tabMap[$tab] ?? $kategori);

        return view('master.index', compact('tab', 'kategori', 'pengarang', 'penerbit', 'rak', 'totalItems'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:kategori,pengarang,penerbit,rak',
            'nama' => 'required|string|max:150',
            'extra' => 'nullable|string|max:255',
        ]);

        $type = $validated['type'];
        $nama = trim($validated['nama']);
        $extra = trim($validated['extra'] ?? '');

        if ($type === 'kategori') {
            $item = Kategori::create([
                'kode_kategori' => 'KAT-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nama), 0, 4)) . '-' . rand(10, 99),
                'nama_kategori' => $nama,
                'deskripsi' => $extra ?: null,
            ]);
        } elseif ($type === 'pengarang') {
            $item = Pengarang::create([
                'nama_pengarang' => $nama,
                'biografi' => $extra ?: null,
            ]);
        } elseif ($type === 'penerbit') {
            $item = Penerbit::create([
                'nama_penerbit' => $nama,
                'alamat' => $extra ?: null,
            ]);
        } else {
            $kode = 'Rak-' . rand(10, 99);
            $item = Rak::create([
                'kode_rak' => $kode,
                'nama_rak' => $nama,
                'lokasi' => $extra ?: 'Lantai 1',
            ]);
        }

        $this->recordActivity('Data Master', 'Tambah', "menambahkan data master [{$type}]", "\"{$nama}\"");

        return response()->json([
            'success' => true,
            'message' => ucfirst($type) . " \"{$nama}\" berhasil ditambahkan.",
            'data' => $item
        ]);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'type' => 'required|in:kategori,pengarang,penerbit,rak',
            'nama' => 'required|string|max:150',
            'extra' => 'nullable|string|max:255',
        ]);

        $type = $validated['type'];
        $nama = trim($validated['nama']);

        if ($type === 'kategori') {
            $item = Kategori::findOrFail($id);
            $item->update(['nama_kategori' => $nama]);
        } elseif ($type === 'pengarang') {
            $item = Pengarang::findOrFail($id);
            $item->update(['nama_pengarang' => $nama]);
        } elseif ($type === 'penerbit') {
            $item = Penerbit::findOrFail($id);
            $item->update(['nama_penerbit' => $nama]);
        } else {
            $item = Rak::findOrFail($id);
            $item->update(['nama_rak' => $nama]);
        }

        $this->recordActivity('Data Master', 'Ubah', "memperbarui data master [{$type}]", "\"{$nama}\"");

        return response()->json([
            'success' => true,
            'message' => ucfirst($type) . " berhasil diperbarui menjadi \"{$nama}\".",
            'data' => $item
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $type = $request->input('type', $request->query('type', 'kategori'));

        try {
            if ($type === 'kategori') {
                $item = Kategori::findOrFail($id);
                $nama = $item->nama_kategori;
                $item->delete();
            } elseif ($type === 'pengarang') {
                $item = Pengarang::findOrFail($id);
                $nama = $item->nama_pengarang;
                $item->delete();
            } elseif ($type === 'penerbit') {
                $item = Penerbit::findOrFail($id);
                $nama = $item->nama_penerbit;
                $item->delete();
            } else {
                $item = Rak::findOrFail($id);
                $nama = $item->nama_rak;
                $item->delete();
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data masih digunakan oleh koleksi buku sehingga tidak dapat dihapus.'
            ], 422);
        }

        $this->recordActivity('Data Master', 'Hapus', "menghapus data master [{$type}]", "\"{$nama}\"");

        return response()->json([
            'success' => true,
            'message' => ucfirst($type) . " \"{$nama}\" berhasil dihapus."
        ]);
    }
}
