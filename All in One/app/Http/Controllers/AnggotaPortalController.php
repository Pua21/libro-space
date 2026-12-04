<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\User;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\DendaPembayaran;

class AnggotaPortalController extends Controller
{
    use LogsActivity;

    protected function resolveMemberUser(): ?User
    {
        $user = Auth::user();
        if (!$user && session()->has('authenticated_user')) {
            $user = User::with('anggota')->find(session('authenticated_user.id'));
        }
        if (!$user || ($user->role !== 'anggota' && !$user->anggota)) {
            $user = User::with('anggota')->where('role', 'anggota')->first();
        }
        return $user;
    }

    public function index()
    {
        $memberUser = $this->resolveMemberUser();
        $anggota = $memberUser?->anggota;
        $memberCode = $anggota->no_anggota ?? 'AGT-DEMO-001';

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

        $rawAvatar = $memberUser?->avatar;
        $memberAvatar = ($rawAvatar && !str_contains($rawAvatar, 'avatar-')) ? asset($rawAvatar) : null;

        $members = Anggota::with('user')->orderBy('id')->get()->map(function ($a) {
            $av = $a->user->avatar ?? null;
            return [
                'id' => $a->no_anggota,
                'name' => $a->user->name ?? 'Anggota',
                'status' => $a->user->status ?? 'aktif',
                'type' => ucfirst($a->tipe_anggota ?? 'mahasiswa'),
                'unit' => $a->jurusan_unit ?? '',
                'email' => $a->user->email ?? '',
                'phone' => $a->no_telepon ?? '',
                'address' => $a->alamat ?? '',
                'avatar' => ($av && !str_contains($av, 'avatar-')) ? asset($av) : null,
                'registeredOn' => $a->tgl_registrasi ? $a->tgl_registrasi->format('Y-m-d') : date('Y-m-d'),
                'expiresOn' => $a->masa_berlaku ? $a->masa_berlaku->format('Y-m-d') : date('Y-m-d', strtotime('+1 year')),
            ];
        })->values()->toArray();

        $loans = Peminjaman::with(['anggota', 'buku', 'pengembalian'])->orderBy('id')->get()->map(function ($l) {
            return [
                'id' => $l->kode_transaksi,
                'memberId' => $l->anggota->no_anggota ?? 'AGT-0001',
                'bookId' => $l->buku->kode_buku ?? 'BK-001',
                'openedOn' => $l->tgl_pinjam ? $l->tgl_pinjam->format('Y-m-d') : date('Y-m-d'),
                'dueOn' => $l->jatuh_tempo ? $l->jatuh_tempo->format('Y-m-d') : date('Y-m-d', strtotime('+14 days')),
                'extensions' => (int) $l->jumlah_perpanjangan,
                'returnedOn' => $l->tgl_kembali_aktual ? $l->tgl_kembali_aktual->format('Y-m-d') : null,
                'condition' => $l->pengembalian?->kondisi_buku,
            ];
        })->values()->toArray();

        $fines = DendaPembayaran::with(['anggota', 'pengembalian.peminjaman'])->orderBy('id')->get()->map(function ($f) {
            $pg = $f->pengembalian;
            return [
                'id' => $f->no_kuitansi,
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
                'name' => 'Petugas Sirkulasi',
                'unit' => 'Sirkulasi & Layanan',
                'email' => 'petugas.demo@example.test',
                'phone' => '0215550123',
                'nip' => 'PTG-DEMO-001',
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

        return view('anggota.portal', compact('portalState', 'memberCode', 'memberAvatar'));
    }

    public function extendLoan(Request $request)
    {
        $validated = $request->validate(['loanId' => 'required|string']);
        $loan = Peminjaman::where('kode_transaksi', $validated['loanId'])->firstOrFail();

        if ($loan->status !== 'dipinjam' || $loan->jumlah_perpanjangan >= 2) {
            return response()->json(['success' => false, 'message' => 'Pinjaman tidak memenuhi syarat perpanjangan.'], 422);
        }

        $newDue = Carbon::parse($loan->jatuh_tempo)->addDays(7)->toDateString();
        $loan->update([
            'jatuh_tempo' => $newDue,
            'jumlah_perpanjangan' => $loan->jumlah_perpanjangan + 1,
        ]);

        $this->recordActivity('Peminjaman', 'Ubah', "memperpanjang masa pinjam {$loan->kode_transaksi}", "Jatuh tempo baru: {$newDue}");
        return response()->json(['success' => true, 'dueOn' => $newDue]);
    }

    public function saveProfile(Request $request)
    {
        $user = $this->resolveMemberUser();
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:100|unique:users,email,' . ($user?->id ?? 0),
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        if ($user) {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);
            if ($user->anggota) {
                $user->anggota->update([
                    'no_telepon' => $validated['phone'],
                    'alamat' => $validated['address'] ?? $user->anggota->alamat,
                ]);
            }
            if (session()->has('authenticated_user')) {
                $sess = session('authenticated_user');
                $sess['nama'] = $user->name;
                $sess['email'] = $user->email;
                session(['authenticated_user' => $sess]);
            }
            $this->recordActivity('Data Anggota', 'Ubah', 'memperbarui profil mandiri anggota', $user->username);
        }

        return response()->json(['success' => true]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'avatar_base64' => 'nullable|string',
        ]);

        $user = $this->resolveMemberUser();
        $avatarPath = null;

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $fileName = 'avatar_' . ($user ? $user->id : 'member') . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('avatars', $fileName, 'public');
            $avatarPath = 'storage/' . $path;
        } elseif ($request->filled('avatar_base64')) {
            $base64 = $request->input('avatar_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
                $ext = strtolower($matches[1]);
                $data = substr($base64, strpos($base64, ',') + 1);
                $decoded = base64_decode($data);
                if ($decoded !== false) {
                    $fileName = 'avatar_' . ($user ? $user->id : 'member') . '_' . time() . '.' . $ext;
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
                'message' => 'Foto profil berhasil diperbarui.',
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
