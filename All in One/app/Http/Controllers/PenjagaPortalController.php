<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Services\SirkulasiService;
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

    public function __construct(protected SirkulasiService $sirkulasi)
    {
    }

    protected function resolveStaffUser(): User
    {
        $user = Auth::user();
        if (!$user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }
        return $user->loadMissing('penjaga');
    }

    protected function buildPortalState(): array
    {
        $staffUser = $this->resolveStaffUser();
        $penjaga = $staffUser->penjaga;
        $rules = $this->sirkulasi->getRules();

        $books = Buku::with(['kategori', 'pengarang', 'rak'])->orderBy('id')->get()->map(function ($b) {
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
                'cover' => $this->sirkulasi->resolveCoverKey($b->judul),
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
                'dueOn' => $l->jatuh_tempo ? $l->jatuh_tempo->format('Y-m-d') : date('Y-m-d', strtotime('+7 days')),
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

        $rawAvatar = $staffUser->avatar;
        $staffAvatar = ($rawAvatar && !str_contains($rawAvatar, 'avatar-')) ? asset($rawAvatar) : null;

        return [
            'today' => date('Y-m-d'),
            'rules' => $rules,
            'books' => $books,
            'members' => $members,
            'loans' => $loans,
            'fines' => $fines,
            'notices' => [],
            'reservations' => [],
            'reminders' => [],
            'staff' => [
                'name' => $staffUser->name,
                'unit' => $penjaga->divisi ?? 'Sirkulasi & Layanan',
                'email' => $staffUser->email,
                'phone' => $penjaga->no_telepon ?? '-',
                'nip' => $penjaga->nip ?? 'PNJ-001',
                'avatar' => $staffAvatar,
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
    }

    public function index()
    {
        $portalState = $this->buildPortalState();
        return view('penjaga.portal', compact('portalState'));
    }

    public function state()
    {
        return response()->json([
            'success' => true,
            'state' => $this->buildPortalState(),
        ]);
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
            ['kode_kategori' => $this->sirkulasi->nextUniqueCode(Kategori::class, 'kode_kategori', 'KAT-', 3)]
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
                'total_stok' => max($validated['stock'] + $existing->stok_dipinjam + $existing->stok_rusak, $validated['stock']),
                'harga_asli' => $validated['price'],
                'tahun_terbit' => $validated['year'],
                'status' => $validated['stock'] > 0 ? 'tersedia' : 'dipinjam',
            ]);
            $this->recordActivity('Data Buku', 'Ubah', 'memperbarui data buku dari Portal Penjaga', $existing->kode_buku);
            return response()->json(['success' => true, 'kode' => $existing->kode_buku, 'state' => $this->buildPortalState()]);
        }

        if (Buku::where('isbn', $validated['isbn'])->exists()) {
            return response()->json(['success' => false, 'message' => 'ISBN sudah tercatat di database.'], 422);
        }

        $kode = $this->sirkulasi->nextUniqueCode(Buku::class, 'kode_buku', 'BK-', 3);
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
            'stok_dipinjam' => 0,
            'stok_rusak' => 0,
            'status' => $validated['stock'] > 0 ? 'tersedia' : 'dipinjam',
        ]);
        $this->recordActivity('Data Buku', 'Tambah', 'menambahkan buku baru dari Portal Penjaga', $book->kode_buku);
        return response()->json(['success' => true, 'kode' => $book->kode_buku, 'state' => $this->buildPortalState()]);
    }

    public function saveMember(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|string',
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:100',
            'type' => 'required|string',
            'status' => 'required|in:aktif,nonaktif,suspend,Aktif,Nonaktif,Suspend',
            'phone' => 'required|string|max:20',
            'unit' => 'nullable|string|max:100',
            'expiresOn' => 'required|date',
            'address' => 'nullable|string|max:500',
        ]);

        $normalizedStatus = strtolower($validated['status']) === 'aktif' ? 'aktif' : 'nonaktif';

        $existing = !empty($validated['id']) ? Anggota::with('user')->where('no_anggota', $validated['id'])->first() : null;
        if ($existing) {
            $emailTaken = User::where('email', $validated['email'])->where('id', '!=', $existing->user_id)->exists();
            if ($emailTaken) {
                return response()->json(['success' => false, 'message' => 'Email sudah digunakan oleh akun lain.'], 422);
            }

            $existing->user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'status' => $normalizedStatus,
            ]);
            $existing->update([
                'tipe_anggota' => strtolower($validated['type']),
                'jurusan_unit' => $validated['unit'] ?? null,
                'no_telepon' => $validated['phone'],
                'alamat' => $validated['address'] ?? null,
                'masa_berlaku' => $validated['expiresOn'],
            ]);
            $this->recordActivity('Data Anggota', 'Ubah', 'memperbarui data anggota dari Portal Penjaga', $existing->no_anggota);
            return response()->json(['success' => true, 'no_anggota' => $existing->no_anggota, 'state' => $this->buildPortalState()]);
        }

        if (User::where('email', $validated['email'])->exists()) {
            return response()->json(['success' => false, 'message' => 'Email sudah terdaftar di sistem.'], 422);
        }

        DB::beginTransaction();
        try {
            $noAnggota = $this->sirkulasi->nextUniqueCode(Anggota::class, 'no_anggota', 'AGT-', 4);
            while (User::where('username', $noAnggota)->exists()) {
                $noAnggota = 'AGT-' . rand(1000, 9999);
            }

            $user = User::create([
                'name' => $validated['name'],
                'username' => $noAnggota,
                'email' => $validated['email'],
                'password' => Hash::make('Anggota2026!'),
                'role' => 'anggota',
                'avatar' => 'images/avatar-nabila.png',
                'status' => $normalizedStatus,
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
            return response()->json(['success' => true, 'no_anggota' => $noAnggota, 'state' => $this->buildPortalState()]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('saveMember failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan data anggota.'], 422);
        }
    }

    public function saveLoan(Request $request)
    {
        $validated = $request->validate([
            'memberId' => 'required|string',
            'bookIds' => 'required|array|min:1',
        ]);

        $anggota = Anggota::with('user')->where('no_anggota', $validated['memberId'])->firstOrFail();
        $staffUser = $this->resolveStaffUser();

        $bukuIds = [];
        foreach ($validated['bookIds'] as $kodeBuku) {
            $buku = Buku::where('kode_buku', $kodeBuku)->first();
            if (!$buku) {
                return response()->json(['success' => false, 'message' => "Buku {$kodeBuku} tidak ditemukan."], 422);
            }
            $bukuIds[] = $buku->id;
        }

        try {
            $createdLoans = $this->sirkulasi->createLoans($anggota, $bukuIds, $staffUser->id);
            $codes = array_map(fn($l) => $l->kode_transaksi, $createdLoans);
            $this->recordActivity('Peminjaman', 'Tambah', 'mencatat peminjaman via Portal Penjaga', implode(', ', $codes));

            return response()->json([
                'success' => true,
                'codes' => $codes,
                'state' => $this->buildPortalState(),
            ]);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            \Log::error('saveLoan failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Gagal mencatat peminjaman.'], 500);
        }
    }

    public function extendLoan(Request $request)
    {
        $validated = $request->validate([
            'loanId' => 'required|string',
        ]);

        $loan = Peminjaman::where('kode_transaksi', $validated['loanId'])->firstOrFail();

        try {
            $updated = $this->sirkulasi->extendLoan($loan);
            $this->recordActivity('Peminjaman', 'Ubah', "memperpanjang pinjaman {$updated->kode_transaksi} via Portal Penjaga", "Jatuh tempo baru: {$updated->jatuh_tempo->format('Y-m-d')}");

            return response()->json([
                'success' => true,
                'dueOn' => $updated->jatuh_tempo->format('Y-m-d'),
                'state' => $this->buildPortalState(),
            ]);
        } catch (\DomainException $e) {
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
        $staffUser = $this->resolveStaffUser();

        try {
            $result = $this->sirkulasi->processReturn($loan, $validated['condition'], $staffUser->id, $validated['notes'] ?? null);
            $this->recordActivity('Pengembalian', 'Tambah', 'mencatat pengembalian via Portal Penjaga', $loan->kode_transaksi);

            return response()->json([
                'success' => true,
                'fineId' => $result['denda']?->no_kuitansi,
                'totalFine' => $result['total_denda'],
                'state' => $this->buildPortalState(),
            ]);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            \Log::error('saveReturn failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Gagal memproses pengembalian.'], 500);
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

        try {
            $paid = $this->sirkulasi->payFine($fine, (float) $validated['tender'], $validated['method']);
            $this->recordActivity('Denda', 'Ubah', 'mencatat pelunasan denda via Portal Penjaga', $paid->no_kuitansi);

            return response()->json([
                'success' => true,
                'state' => $this->buildPortalState(),
            ]);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function saveStaff(Request $request)
    {
        $user = $this->resolveStaffUser();
        $validated = $request->validate([
            'email' => 'required|email|max:100|unique:users,email,' . $user->id,
            'phone' => 'required|string|max:20',
        ]);

        $user->update(['email' => $validated['email']]);
        if ($user->penjaga) {
            $user->penjaga->update(['no_telepon' => $validated['phone']]);
        }
        $this->recordActivity('Profil', 'Ubah', 'memperbarui kontak penjaga via Portal Penjaga', $user->username);

        return response()->json(['success' => true, 'state' => $this->buildPortalState()]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'avatar_base64' => 'nullable|string',
        ]);

        $user = $this->resolveStaffUser();
        $avatarPath = null;
        $allowedExts = ['jpeg', 'jpg', 'png', 'webp', 'gif'];

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, $allowedExts, true)) {
                return response()->json(['success' => false, 'message' => 'Format gambar tidak diizinkan.'], 422);
            }
            $fileName = 'avatar_penjaga_' . $user->id . '_' . time() . '.' . $ext;
            $path = $file->storeAs('avatars', $fileName, 'public');
            $avatarPath = 'storage/' . $path;
        } elseif ($request->filled('avatar_base64')) {
            $base64 = $request->input('avatar_base64');
            if (preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,/', $base64, $matches)) {
                $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
                $data = substr($base64, strpos($base64, ',') + 1);
                $decoded = base64_decode($data, true);
                if ($decoded !== false && strlen($decoded) <= 5 * 1024 * 1024 && @getimagesizefromstring($decoded) !== false) {
                    $fileName = 'avatar_penjaga_' . $user->id . '_' . time() . '.' . $ext;
                    Storage::disk('public')->put('avatars/' . $fileName, $decoded);
                    $avatarPath = 'storage/avatars/' . $fileName;
                }
            }
        }

        if ($avatarPath) {
            $user->avatar = $avatarPath;
            $user->save();

            if (session()->has('authenticated_user')) {
                $sess = session('authenticated_user');
                $sess['avatar'] = $avatarPath;
                session(['authenticated_user' => $sess]);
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
