<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\User;
use App\Models\Penjaga;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Pengarang;
use App\Models\Penerbit;
use App\Models\Rak;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\DendaPembayaran;

class PenjagaPortalController extends Controller
{
    use LogsActivity;

    protected function resolveGuardUser(): ?User
    {
        $user = Auth::user();
        if (!$user && session()->has('authenticated_user')) {
            $user = User::with('penjaga')->find(session('authenticated_user.id'));
        }
        if (!$user) {
            $user = User::with('penjaga')->where('role', 'penjaga')->first() ?? User::with('penjaga')->first();
        }
        return $user;
    }

    public function index()
    {
        $guardUser = $this->resolveGuardUser();
        $penjaga = $guardUser?->penjaga;

        $coverMap = [
            'Laskar Pelangi' => 'laskar',
            'Filosofi Teras' => 'filosofi',
            'Cantik Itu Luka' => 'cantik',
            'Atomic Habits' => 'atomic',
            'Sapiens' => 'sapiens',
            'Negeri 5 Menara' => 'negeri',
            'Bumi Manusia' => 'bumi',
        ];

        $books = Buku::with(['kategori', 'pengarang', 'rak'])->orderBy('id')->get()->map(function ($b) use ($coverMap) {
            return [
                'id' => $b->kode_buku,
                'db_id' => $b->id,
                'title' => $b->judul,
                'author' => $b->pengarang->nama_pengarang ?? '-',
                'category' => $b->kategori->nama_kategori ?? 'Umum',
                'isbn' => preg_replace('/\D/', '', $b->isbn) ?: '9786020000000',
                'rack' => $b->rak->kode_rak ?? 'A-01',
                'stock' => (int) $b->stok_tersedia,
                'price' => (int) $b->harga_asli,
                'cover' => $coverMap[$b->judul] ?? null,
                'year' => (int) ($b->tahun_terbit ?? 2020),
                'popularity' => 50,
                'description' => $b->sinopsis ?? '',
            ];
        })->values()->toArray();

        $members = Anggota::with('user')->orderBy('id')->get()->map(function ($a) {
            return [
                'id' => $a->no_anggota,
                'db_id' => $a->id,
                'name' => $a->user->name ?? 'Anggota',
                'status' => $a->user->status ?? 'aktif',
                'type' => ucfirst($a->tipe_anggota ?? 'mahasiswa'),
                'unit' => $a->jurusan_unit ?? '',
                'email' => $a->user->email ?? '',
                'phone' => $a->no_telepon ?? '',
                'address' => $a->alamat ?? '',
                'registeredOn' => $a->tgl_registrasi ? $a->tgl_registrasi->format('Y-m-d') : date('Y-m-d'),
                'expiresOn' => $a->masa_berlaku ? $a->masa_berlaku->format('Y-m-d') : date('Y-m-d', strtotime('+1 year')),
            ];
        })->values()->toArray();

        $loans = Peminjaman::with(['anggota', 'buku', 'pengembalian'])->orderBy('id')->get()->map(function ($l) {
            return [
                'id' => $l->kode_transaksi,
                'db_id' => $l->id,
                'memberId' => $l->anggota->no_anggota ?? 'AGT-0001',
                'bookId' => $l->buku->kode_buku ?? 'BK-001',
                'openedOn' => $l->tgl_pinjam ? $l->tgl_pinjam->format('Y-m-d') : date('Y-m-d'),
                'dueOn' => $l->jatuh_tempo ? $l->jatuh_tempo->format('Y-m-d') : date('Y-m-d', strtotime('+14 days')),
                'extensions' => (int) $l->jumlah_perpanjangan,
                'returnedOn' => $l->tgl_kembali_aktual ? $l->tgl_kembali_aktual->format('Y-m-d') : null,
                'condition' => $l->pengembalian?->kondisi_buku,
                'notes' => $l->pengembalian?->catatan_pemeriksaan ?? $l->catatan,
            ];
        })->values()->toArray();

        $fines = DendaPembayaran::with(['anggota', 'pengembalian.peminjaman'])->orderBy('id')->get()->map(function ($f) {
            $pg = $f->pengembalian;
            return [
                'id' => $f->no_kuitansi,
                'db_id' => $f->id,
                'loanId' => $pg?->peminjaman?->kode_transaksi ?? 'PJ-0001',
                'memberId' => $f->anggota->no_anggota ?? 'AGT-0001',
                'total' => (int) $f->total_tagihan,
                'late' => (int) ($pg->denda_terlambat ?? 0),
                'conditionFee' => (int) ($pg->denda_kondisi ?? 0),
                'recordedOn' => $pg?->tgl_dikembalikan ? $pg->tgl_dikembalikan->format('Y-m-d') : date('Y-m-d'),
                'paidOn' => $f->tgl_bayar ? Carbon::parse($f->tgl_bayar)->format('Y-m-d') : null,
                'method' => $f->status_bayar === 'lunas' ? ucfirst(str_replace('_', ' ', $f->metode_bayar ?? 'tunai')) : null,
                'tender' => $f->uang_diterima ? (int) $f->uang_diterima : null,
            ];
        })->values()->toArray();

        $rawAvatar = $guardUser?->avatar;
        $guardAvatar = ($rawAvatar && !str_contains($rawAvatar, 'avatar-')) ? asset($rawAvatar) : null;

        $portalState = [
            'today' => date('Y-m-d'),
            'books' => $books,
            'members' => $members,
            'loans' => $loans,
            'fines' => $fines,
            'notices' => [],
            'reservations' => [],
            'reminders' => [],
            'staff' => [
                'name' => $guardUser->name ?? 'Penjaga Demo',
                'unit' => $penjaga->divisi ?? 'Sirkulasi & Layanan',
                'email' => $guardUser->email ?? 'penjaga.demo@example.test',
                'phone' => $penjaga->no_telepon ?? '0215550124',
                'nip' => $penjaga->nip ?? 'PNJ-DEMO-001',
                'avatar' => $guardAvatar,
            ],
            'sequences' => [
                'PJ' => (Peminjaman::max('id') ?? 0) + 1,
                'DN' => (DendaPembayaran::max('id') ?? 0) + 1,
                'NT' => 1,
                'RS' => 1,
                'BK' => (Buku::max('id') ?? 0) + 1,
                'AGT' => (Anggota::max('id') ?? 0) + 1,
            ],
        ];

        return view('penjaga.portal', compact('portalState'));
    }

    public function saveBook(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|string',
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:150',
            'category' => 'required|string|max:100',
            'rack' => 'required|string|max:50',
            'isbn' => 'required|string|max:30',
            'stock' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0',
            'year' => 'required|integer|min:1400|max:2100',
        ]);

        $kategori = Kategori::firstOrCreate(
            ['nama_kategori' => $validated['category']],
            ['kode_kategori' => 'KAT-' . rand(100, 999)]
        );
        $pengarang = Pengarang::firstOrCreate(['nama_pengarang' => $validated['author']]);
        $penerbit = Penerbit::firstOrCreate(['nama_penerbit' => 'Gramedia Pustaka Utama']);
        $rak = Rak::where('kode_rak', $validated['rack'])->first();
        if (!$rak) {
            $rak = Rak::create(['kode_rak' => $validated['rack'], 'nama_rak' => $validated['rack'], 'lokasi' => 'Lantai 1']);
        }

        $existing = !empty($validated['id']) ? Buku::where('kode_buku', $validated['id'])->first() : null;
        if ($existing) {
            $existing->update([
                'judul' => $validated['title'],
                'pengarang_id' => $pengarang->id,
                'kategori_id' => $kategori->id,
                'rak_id' => $rak->id,
                'isbn' => $validated['isbn'],
                'stok_tersedia' => $validated['stock'],
                'total_stok' => max($validated['stock'] + $existing->stok_dipinjam, $validated['stock']),
                'harga_asli' => $validated['price'],
                'tahun_terbit' => $validated['year'],
                'status' => $validated['stock'] > 0 ? 'tersedia' : 'dipinjam',
            ]);
            $this->recordActivity('Data Buku', 'Ubah', 'memperbarui data buku dari Portal Penjaga', $existing->kode_buku);
            return response()->json(['success' => true, 'kode' => $existing->kode_buku]);
        }

        $nextNum = (Buku::max('id') ?? 0) + 1;
        $kode = 'BK-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
        $book = Buku::create([
            'kode_buku' => $kode,
            'isbn' => $validated['isbn'],
            'judul' => $validated['title'],
            'kategori_id' => $kategori->id,
            'pengarang_id' => $pengarang->id,
            'penerbit_id' => $penerbit->id,
            'rak_id' => $rak->id,
            'tahun_terbit' => $validated['year'],
            'harga_asli' => $validated['price'],
            'total_stok' => $validated['stock'],
            'stok_tersedia' => $validated['stock'],
            'status' => $validated['stock'] > 0 ? 'tersedia' : 'dipinjam',
        ]);
        $this->recordActivity('Data Buku', 'Tambah', 'menambahkan buku baru dari Portal Penjaga', $book->kode_buku);
        return response()->json(['success' => true, 'kode' => $book->kode_buku]);
    }

    public function saveMember(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|string',
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:100',
            'type' => 'required|string',
            'status' => 'required|string',
            'phone' => 'required|string|max:20',
            'unit' => 'nullable|string|max:100',
            'expiresOn' => 'required|date',
            'address' => 'nullable|string|max:500',
        ]);

        $existing = !empty($validated['id']) ? Anggota::with('user')->where('no_anggota', $validated['id'])->first() : null;
        if ($existing) {
            $existing->user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'status' => strtolower($validated['status']),
            ]);
            $existing->update([
                'tipe_anggota' => strtolower($validated['type']),
                'jurusan_unit' => $validated['unit'] ?? null,
                'no_telepon' => $validated['phone'],
                'alamat' => $validated['address'] ?? null,
                'masa_berlaku' => $validated['expiresOn'],
            ]);
            $this->recordActivity('Data Anggota', 'Ubah', 'memperbarui data anggota dari Portal Penjaga', $existing->no_anggota);
            return response()->json(['success' => true, 'no_anggota' => $existing->no_anggota]);
        }

        DB::beginTransaction();
        try {
            $nextId = (User::max('id') ?? 0) + 1;
            $noAnggota = 'AGT-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
            $user = User::create([
                'name' => $validated['name'],
                'username' => $noAnggota,
                'email' => $validated['email'],
                'password' => Hash::make('Anggota2026!'),
                'role' => 'anggota',
                'avatar' => 'images/avatar-nabila.png',
                'status' => strtolower($validated['status']),
            ]);
            Anggota::create([
                'user_id' => $user->id,
                'no_anggota' => $noAnggota,
                'tipe_anggota' => strtolower($validated['type']),
                'jurusan_unit' => $validated['unit'] ?? null,
                'no_telepon' => $validated['phone'],
                'alamat' => $validated['address'] ?? null,
                'tgl_registrasi' => now()->toDateString(),
                'masa_berlaku' => $validated['expiresOn'],
                'barcode' => 'BAR-' . $noAnggota,
            ]);
            DB::commit();
            $this->recordActivity('Data Anggota', 'Tambah', 'mendaftarkan anggota baru dari Portal Penjaga', $noAnggota);
            return response()->json(['success' => true, 'no_anggota' => $noAnggota]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function saveLoan(Request $request)
    {
        $validated = $request->validate([
            'memberId' => 'required|string',
            'bookIds' => 'required|array|min:1',
        ]);

        $anggota = Anggota::where('no_anggota', $validated['memberId'])->firstOrFail();
        $penjagaId = $this->resolveGuardUser()?->id ?? User::whereIn('role', ['penjaga', 'petugas', 'admin'])->value('id');

        DB::beginTransaction();
        try {
            $createdCodes = [];
            foreach ($validated['bookIds'] as $kodeBuku) {
                $buku = Buku::where('kode_buku', $kodeBuku)->lockForUpdate()->firstOrFail();
                if ($buku->stok_tersedia < 1) {
                    throw new \RuntimeException("Stok buku {$buku->judul} habis.");
                }
                $nextNum = (Peminjaman::max('id') ?? 0) + 1;
                $kode = 'PJ-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
                while (Peminjaman::where('kode_transaksi', $kode)->exists()) {
                    $nextNum++;
                    $kode = 'PJ-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
                }

                Peminjaman::create([
                    'kode_transaksi' => $kode,
                    'anggota_id' => $anggota->id,
                    'buku_id' => $buku->id,
                    'petugas_id' => $penjagaId,
                    'tgl_pinjam' => now()->toDateString(),
                    'jatuh_tempo' => now()->addDays(14)->toDateString(),
                    'status' => 'dipinjam',
                ]);
                $buku->decrement('stok_tersedia');
                $buku->increment('stok_dipinjam');
                if ($buku->stok_tersedia <= 0) {
                    $buku->update(['status' => 'dipinjam']);
                }
                $createdCodes[] = $kode;
            }
            $this->recordActivity('Peminjaman', 'Tambah', 'mencatat peminjaman via Portal Penjaga', implode(', ', $createdCodes));
            DB::commit();
            return response()->json(['success' => true, 'codes' => $createdCodes]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function saveReturn(Request $request)
    {
        $validated = $request->validate([
            'loanId' => 'required|string',
            'condition' => 'required|in:baik,rusak_ringan,rusak_berat,hilang',
            'notes' => 'nullable|string|max:500',
        ]);

        $loan = Peminjaman::with('buku')->where('kode_transaksi', $validated['loanId'])->firstOrFail();
        if ($loan->status === 'kembali' || Pengembalian::where('peminjaman_id', $loan->id)->exists()) {
            return response()->json(['success' => true, 'message' => 'Sudah dikembalikan.']);
        }

        $penjagaId = $this->resolveGuardUser()?->id ?? User::whereIn('role', ['penjaga', 'petugas', 'admin'])->value('id');
        $today = Carbon::today();
        $lateDays = max(0, Carbon::parse($loan->jatuh_tempo)->startOfDay()->diffInDays($today, false));
        $dendaTerlambat = $lateDays * 1000;
        $dendaKondisi = match ($validated['condition']) {
            'rusak_ringan' => 5000,
            'rusak_berat' => 20000,
            'hilang' => (int) ($loan->buku->harga_asli ?? 100000),
            default => 0,
        };
        $total = $dendaTerlambat + $dendaKondisi;

        DB::beginTransaction();
        try {
            $nextNum = (Pengembalian::max('id') ?? 0) + 1;
            $kodeKembali = 'PG-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
            $pg = Pengembalian::create([
                'kode_pengembalian' => $kodeKembali,
                'peminjaman_id' => $loan->id,
                'petugas_id' => $penjagaId,
                'tgl_dikembalikan' => $today->toDateString(),
                'hari_terlambat' => $lateDays,
                'kondisi_buku' => $validated['condition'],
                'denda_terlambat' => $dendaTerlambat,
                'denda_kondisi' => $dendaKondisi,
                'total_denda' => $total,
                'catatan_pemeriksaan' => $validated['notes'] ?? null,
            ]);

            $loan->update(['status' => 'kembali', 'tgl_kembali_aktual' => $today->toDateString()]);
            if ($loan->buku) {
                $loan->buku->decrement('stok_dipinjam');
                if ($validated['condition'] === 'baik') {
                    $loan->buku->increment('stok_tersedia');
                    $loan->buku->update(['status' => 'tersedia']);
                } else {
                    $loan->buku->increment('stok_rusak');
                }
            }

            if ($total > 0) {
                $dnNum = (DendaPembayaran::max('id') ?? 0) + 1;
                DendaPembayaran::create([
                    'no_kuitansi' => 'DN-' . str_pad($dnNum, 4, '0', STR_PAD_LEFT),
                    'pengembalian_id' => $pg->id,
                    'anggota_id' => $loan->anggota_id,
                    'petugas_id' => $penjagaId,
                    'total_tagihan' => $total,
                    'status_bayar' => 'tertunggak',
                ]);
            }

            $this->recordActivity('Pengembalian', 'Tambah', 'mencatat pengembalian via Portal Penjaga', $loan->kode_transaksi);
            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function payFine(Request $request)
    {
        $validated = $request->validate([
            'fineId' => 'required|string',
            'method' => 'required|string',
            'tender' => 'required|numeric|min:0',
        ]);

        $fine = DendaPembayaran::where('no_kuitansi', $validated['fineId'])->firstOrFail();
        $method = str_contains(strtolower($validated['method']), 'qris') ? 'qris_dinamis' : (str_contains(strtolower($validated['method']), 'transfer') ? 'transfer' : 'tunai');

        $fine->update([
            'metode_bayar' => $method,
            'uang_diterima' => $validated['tender'],
            'uang_kembalian' => max(0, $validated['tender'] - $fine->total_tagihan),
            'status_bayar' => 'lunas',
            'tgl_bayar' => now(),
        ]);

        $this->recordActivity('Denda', 'Ubah', 'mencatat pelunasan denda via Portal Penjaga', $fine->no_kuitansi);
        return response()->json(['success' => true]);
    }

    public function saveStaff(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:100',
            'phone' => 'required|string|max:20',
        ]);

        $user = $this->resolveGuardUser();
        if ($user) {
            $user->update(['email' => $validated['email']]);
            if ($user->penjaga) {
                $user->penjaga->update(['no_telepon' => $validated['phone']]);
            }
            $this->recordActivity('Profil', 'Ubah', 'memperbarui kontak penjaga via Portal Penjaga', $user->username);
        }
        return response()->json(['success' => true]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'avatar_base64' => 'nullable|string',
        ]);

        $user = $this->resolveGuardUser();
        $avatarPath = null;

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $fileName = 'avatar_penjaga_' . ($user ? $user->id : 'guard') . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('avatars', $fileName, 'public');
            $avatarPath = 'storage/' . $path;
        } elseif ($request->filled('avatar_base64')) {
            $base64 = $request->input('avatar_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
                $ext = strtolower($matches[1]);
                $data = substr($base64, strpos($base64, ',') + 1);
                $decoded = base64_decode($data);
                if ($decoded !== false) {
                    $fileName = 'avatar_penjaga_' . ($user ? $user->id : 'guard') . '_' . time() . '.' . $ext;
                    Storage::disk('public')->put('avatars/' . $fileName, $decoded);
                    $avatarPath = 'storage/avatars/' . $fileName;
                }
            }
        }

        if ($avatarPath) {
            if ($user) {
                $user->avatar = $avatarPath;
                $user->save();

                if (session()->has('authenticated_user')) {
                    $sess = session('authenticated_user');
                    $sess['avatar'] = $avatarPath;
                    session(['authenticated_user' => $sess]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Foto profil penjaga berhasil diperbarui.',
                'avatar_url' => asset($avatarPath),
                'avatar_path' => $avatarPath,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Tidak ada file gambar valid yang dikirim.',
        ], 422);
    }
}
