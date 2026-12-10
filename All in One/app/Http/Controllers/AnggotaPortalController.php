<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Services\SirkulasiService;
use App\Models\User;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\DendaPembayaran;

class AnggotaPortalController extends Controller
{
    use LogsActivity;

    public function __construct(protected SirkulasiService $sirkulasi)
    {
    }

    protected function resolveMemberUser(): User
    {
        $user = Auth::user();
        if (!$user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        $user->loadMissing('anggota');

        if ($user->role === 'admin' && !$user->anggota) {
            $preview = User::with('anggota')->where('role', 'anggota')->whereHas('anggota')->first();
            if ($preview) {
                return $preview;
            }
        }

        if (!$user->anggota) {
            abort(403, 'Profil keanggotaan tidak ditemukan untuk akun ini.');
        }

        return $user;
    }

    protected function buildPortalState(): array
    {
        $memberUser = $this->resolveMemberUser();
        $anggota = $memberUser->anggota;
        $memberCode = $anggota->no_anggota;
        $rules = $this->sirkulasi->getRules();

        $books = Buku::with(['kategori', 'pengarang', 'rak'])->orderBy('id')->get()->map(function ($b) {
            return [
                'id' => $b->kode_buku,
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

        $members = Anggota::with('user')->where('id', $anggota->id)->get()->map(function ($a) {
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

        $loanModels = Peminjaman::with(['anggota', 'buku', 'pengembalian'])
            ->where('anggota_id', $anggota->id)
            ->orderBy('id')
            ->get();

        $loans = $loanModels->map(function ($l) {
            return [
                'id' => $l->kode_transaksi,
                'memberId' => $l->anggota->no_anggota ?? 'AGT-0001',
                'bookId' => $l->buku->kode_buku ?? 'BK-001',
                'openedOn' => $l->tgl_pinjam ? $l->tgl_pinjam->format('Y-m-d') : date('Y-m-d'),
                'dueOn' => $l->jatuh_tempo ? $l->jatuh_tempo->format('Y-m-d') : date('Y-m-d', strtotime('+7 days')),
                'extensions' => (int) $l->jumlah_perpanjangan,
                'returnedOn' => $l->tgl_kembali_aktual ? $l->tgl_kembali_aktual->format('Y-m-d') : null,
                'condition' => $l->pengembalian?->kondisi_buku,
            ];
        })->values()->toArray();

        $fineModels = DendaPembayaran::with(['anggota', 'pengembalian.peminjaman'])
            ->where('anggota_id', $anggota->id)
            ->orderBy('id')
            ->get();

        $fines = $fineModels->map(function ($f) {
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

        // Generate real-time notifications from active loans & unpaid fines
        $notices = [];
        $today = Carbon::today();
        $noticeSeq = 1;

        foreach ($loanModels as $loan) {
            if ($loan->status === 'kembali' || $loan->tgl_kembali_aktual !== null) {
                continue;
            }
            $due = Carbon::parse($loan->jatuh_tempo)->startOfDay();
            $diff = $today->diffInDays($due, false);
            $judul = $loan->buku->judul ?? 'Buku';

            if ($diff < 0) {
                $lateDays = abs($diff);
                $notices[] = [
                    'id' => 'NT-' . str_pad((string) $noticeSeq++, 4, '0', STR_PAD_LEFT),
                    'memberId' => $memberCode,
                    'title' => "{$judul} terlambat {$lateDays} hari",
                    'body' => "Segera kembalikan buku ({$loan->kode_transaksi}) ke meja sirkulasi untuk menyelesaikan pengembalian.",
                    'date' => $today->toDateString(),
                    'read' => false,
                    'tone' => 'danger',
                    'icon' => 'warning',
                ];
            } elseif ($diff <= 2) {
                $when = $diff === 0 ? 'hari ini' : ($diff === 1 ? 'besok' : "dalam {$diff} hari");
                $notices[] = [
                    'id' => 'NT-' . str_pad((string) $noticeSeq++, 4, '0', STR_PAD_LEFT),
                    'memberId' => $memberCode,
                    'title' => "{$judul} jatuh tempo {$when}",
                    'body' => "Kembalikan ke meja sirkulasi atau lakukan perpanjangan mandiri sebelum batas waktu.",
                    'date' => $today->toDateString(),
                    'read' => false,
                    'tone' => 'warning',
                    'icon' => 'calendar_month',
                ];
            }
        }

        foreach ($fineModels as $fine) {
            if ($fine->status_bayar === 'tertunggak') {
                $notices[] = [
                    'id' => 'NT-' . str_pad((string) $noticeSeq++, 4, '0', STR_PAD_LEFT),
                    'memberId' => $memberCode,
                    'title' => "Tagihan denda {$fine->no_kuitansi} belum lunas",
                    'body' => 'Total tagihan Rp ' . number_format((int) $fine->total_tagihan, 0, ',', '.') . '. Silakan lunasi di meja sirkulasi.',
                    'date' => $today->toDateString(),
                    'read' => false,
                    'tone' => 'warning',
                    'icon' => 'receipt_long',
                ];
            }
        }

        $rawAvatar = $memberUser->avatar;
        $memberAvatar = ($rawAvatar && !str_contains($rawAvatar, 'avatar-')) ? asset($rawAvatar) : null;

        return [
            'memberCode' => $memberCode,
            'memberAvatar' => $memberAvatar,
            'portalState' => [
                'today' => $today->toDateString(),
                'rules' => $rules,
                'books' => $books,
                'members' => $members,
                'loans' => $loans,
                'fines' => $fines,
                'notices' => $notices,
                'reservations' => [],
                'reminders' => [],
                'staff' => [
                    'name' => 'Penjaga Sirkulasi',
                    'unit' => 'Sirkulasi & Layanan',
                    'email' => 'penjaga.demo@example.test',
                    'phone' => '0215550124',
                    'nip' => 'PNJ-DEMO-001',
                ],
                'sequences' => [
                    'PJ' => (Peminjaman::max('id') ?? 0) + 1,
                    'DN' => (DendaPembayaran::max('id') ?? 0) + 1,
                    'NT' => $noticeSeq,
                    'RS' => 1,
                    'BK' => (Buku::max('id') ?? 0) + 1,
                    'AGT' => (Anggota::max('id') ?? 0) + 1,
                ],
            ],
        ];
    }

    public function index()
    {
        $built = $this->buildPortalState();
        return view('anggota.portal', [
            'portalState' => $built['portalState'],
            'memberCode' => $built['memberCode'],
            'memberAvatar' => $built['memberAvatar'],
        ]);
    }

    public function state()
    {
        $built = $this->buildPortalState();
        return response()->json([
            'success' => true,
            'state' => $built['portalState'],
        ]);
    }

    public function extendLoan(Request $request)
    {
        $validated = $request->validate(['loanId' => 'required|string']);
        $memberUser = $this->resolveMemberUser();
        $loan = Peminjaman::where('kode_transaksi', $validated['loanId'])->firstOrFail();

        if ($memberUser->role !== 'admin' && $loan->anggota_id !== $memberUser->anggota->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Anda hanya dapat memperpanjang pinjaman milik sendiri.',
            ], 403);
        }

        try {
            $updated = $this->sirkulasi->extendLoan($loan);
            $this->recordActivity('Peminjaman', 'Ubah', "memperpanjang masa pinjam {$updated->kode_transaksi}", "Jatuh tempo baru: {$updated->jatuh_tempo->format('Y-m-d')}");
            $built = $this->buildPortalState();

            return response()->json([
                'success' => true,
                'dueOn' => $updated->jatuh_tempo->format('Y-m-d'),
                'state' => $built['portalState'],
            ]);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function saveProfile(Request $request)
    {
        $user = $this->resolveMemberUser();
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:100|unique:users,email,' . $user->id,
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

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
        $built = $this->buildPortalState();

        return response()->json(['success' => true, 'state' => $built['portalState']]);
    }

    public function updatePassword(Request $request)
    {
        $user = $this->resolveMemberUser();
        $validated = $request->validate([
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ], [
            'old_password.required' => 'Kata sandi lama wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (!Hash::check($validated['old_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi lama tidak cocok.',
            ], 422);
        }

        $user->update(['password' => Hash::make($validated['new_password'])]);
        $this->recordActivity('Profil', 'Login_Keamanan', 'mengubah kata sandi akun anggota', $user->username);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'avatar_base64' => 'nullable|string',
        ]);

        $user = $this->resolveMemberUser();
        $avatarPath = null;
        $allowedExts = ['jpeg', 'jpg', 'png', 'webp', 'gif'];

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, $allowedExts, true)) {
                return response()->json(['success' => false, 'message' => 'Format gambar tidak diizinkan.'], 422);
            }
            $fileName = 'avatar_' . $user->id . '_' . time() . '.' . $ext;
            $path = $file->storeAs('avatars', $fileName, 'public');
            $avatarPath = 'storage/' . $path;
        } elseif ($request->filled('avatar_base64')) {
            $base64 = $request->input('avatar_base64');
            if (preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,/', $base64, $matches)) {
                $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
                $data = substr($base64, strpos($base64, ',') + 1);
                $decoded = base64_decode($data, true);
                if ($decoded !== false && strlen($decoded) <= 5 * 1024 * 1024 && @getimagesizefromstring($decoded) !== false) {
                    $fileName = 'avatar_' . $user->id . '_' . time() . '.' . $ext;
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
