<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\DendaPembayaran;
use App\Models\PengaturanSistem;

class SirkulasiService
{
    public function getRules(): array
    {
        return [
            'lama_pinjam_default' => max(1, (int) PengaturanSistem::getVal('lama_pinjam_default', 7)),
            'max_buku_pinjam' => max(1, (int) PengaturanSistem::getVal('max_buku_pinjam', 3)),
            'max_perpanjangan' => max(0, (int) PengaturanSistem::getVal('max_perpanjangan', 2)),
            'grace_period' => max(0, (int) PengaturanSistem::getVal('grace_period', 1)),
            'allow_pinjam_denda' => (bool) PengaturanSistem::getVal('allow_pinjam_denda', false),
            'denda_harian' => max(0, (int) PengaturanSistem::getVal('denda_harian', 1000)),
            'denda_rusak_ringan' => max(0, (int) PengaturanSistem::getVal('denda_rusak_ringan', 50000)),
            'denda_hilang' => max(0, (int) PengaturanSistem::getVal('denda_hilang', 100000)),
        ];
    }

    public function resolveCoverKey(?string $judul): ?string
    {
        if (!$judul) {
            return null;
        }
        $lower = mb_strtolower($judul);
        $map = [
            'laskar pelangi' => 'laskar',
            'filosofi teras' => 'filosofi',
            'cantik itu luka' => 'cantik',
            'atomic habits' => 'atomic',
            'sapiens' => 'sapiens',
            'negeri 5 menara' => 'negeri',
            'bumi manusia' => 'bumi',
        ];
        foreach ($map as $keyword => $key) {
            if (str_contains($lower, $keyword)) {
                return $key;
            }
        }
        return null;
    }

    public function validateMemberCanBorrow(Anggota $anggota, int $requestedCount = 1): ?string
    {
        $anggota->loadMissing('user');
        $rules = $this->getRules();

        if (!$anggota->user || $anggota->user->status !== 'aktif') {
            return 'Status akun anggota tidak aktif.';
        }

        if ($anggota->masa_berlaku && Carbon::parse($anggota->masa_berlaku)->endOfDay()->isPast()) {
            return 'Masa berlaku kartu anggota sudah kedaluwarsa.';
        }

        $activeLoans = Peminjaman::where('anggota_id', $anggota->id)
            ->whereIn('status', ['dipinjam', 'terlambat'])
            ->get();

        if (($activeLoans->count() + $requestedCount) > $rules['max_buku_pinjam']) {
            return "Batas maksimal peminjaman ({$rules['max_buku_pinjam']} buku aktif) akan terlampaui.";
        }

        if (!$rules['allow_pinjam_denda']) {
            $hasUnpaidFine = DendaPembayaran::where('anggota_id', $anggota->id)
                ->where('status_bayar', 'tertunggak')
                ->exists();
            if ($hasUnpaidFine) {
                return 'Anggota masih memiliki tagihan denda tertunggak yang belum dilunasi.';
            }

            $today = Carbon::today();
            $hasOverdue = $activeLoans->contains(function ($loan) use ($today) {
                return $loan->status === 'terlambat'
                    || ($loan->jatuh_tempo && Carbon::parse($loan->jatuh_tempo)->startOfDay()->lt($today));
            });
            if ($hasOverdue) {
                return 'Anggota masih memiliki buku yang terlambat dikembalikan.';
            }
        }

        return null;
    }

    public function calculateFine(Peminjaman $loan, string $kondisiBuku, ?Carbon $returnDate = null): array
    {
        $rules = $this->getRules();
        $today = ($returnDate ?? Carbon::today())->copy()->startOfDay();
        $due = Carbon::parse($loan->jatuh_tempo)->startOfDay();

        $rawLateDays = max(0, $due->diffInDays($today, false));
        $billableLateDays = $rawLateDays > $rules['grace_period']
            ? ($rawLateDays - $rules['grace_period'])
            : 0;

        $dendaTerlambat = $billableLateDays * $rules['denda_harian'];
        $dendaKondisi = match ($kondisiBuku) {
            'rusak_ringan' => $rules['denda_rusak_ringan'],
            'rusak_berat', 'hilang' => $rules['denda_hilang'],
            default => 0,
        };

        return [
            'hari_terlambat' => $rawLateDays,
            'hari_dikenakan_denda' => $billableLateDays,
            'denda_terlambat' => $dendaTerlambat,
            'denda_kondisi' => $dendaKondisi,
            'total_denda' => $dendaTerlambat + $dendaKondisi,
        ];
    }

    public function createLoans(
        Anggota $anggota,
        array $bukuIds,
        int $staffUserId,
        ?string $tglPinjam = null,
        ?string $jatuhTempo = null,
        ?string $catatan = null
    ): array {
        $rules = $this->getRules();
        $error = $this->validateMemberCanBorrow($anggota, count($bukuIds));
        if ($error !== null) {
            throw new \DomainException($error);
        }

        $pinjamDate = $tglPinjam ? Carbon::parse($tglPinjam)->toDateString() : Carbon::today()->toDateString();
        $dueDate = $jatuhTempo
            ? Carbon::parse($jatuhTempo)->toDateString()
            : Carbon::parse($pinjamDate)->addDays($rules['lama_pinjam_default'])->toDateString();

        return DB::transaction(function () use ($anggota, $bukuIds, $staffUserId, $pinjamDate, $dueDate, $catatan) {
            $created = [];
            foreach ($bukuIds as $bukuId) {
                $buku = Buku::lockForUpdate()->findOrFail($bukuId);
                if ($buku->stok_tersedia < 1) {
                    throw new \DomainException("Stok buku \"{$buku->judul}\" sedang habis.");
                }

                $kode = $this->nextUniqueCode(Peminjaman::class, 'kode_transaksi', 'PJ-', 4);

                $pinjam = Peminjaman::create([
                    'kode_transaksi' => $kode,
                    'anggota_id' => $anggota->id,
                    'buku_id' => $buku->id,
                    'petugas_id' => $staffUserId,
                    'tgl_pinjam' => $pinjamDate,
                    'jatuh_tempo' => $dueDate,
                    'jumlah_perpanjangan' => 0,
                    'status' => 'dipinjam',
                    'catatan' => $catatan,
                ]);

                $buku->decrement('stok_tersedia');
                $buku->increment('stok_dipinjam');
                $buku->refresh();
                if ($buku->stok_tersedia <= 0) {
                    $buku->update(['status' => 'dipinjam']);
                }

                $created[] = $pinjam;
            }
            return $created;
        });
    }

    public function extendLoan(Peminjaman $loan): Peminjaman
    {
        $rules = $this->getRules();
        $loan->loadMissing('anggota.user');

        if ($loan->status === 'kembali' || $loan->tgl_kembali_aktual !== null) {
            throw new \DomainException('Pinjaman sudah dikembalikan.');
        }

        $today = Carbon::today();
        if ($loan->status === 'terlambat' || Carbon::parse($loan->jatuh_tempo)->startOfDay()->lt($today)) {
            throw new \DomainException('Pinjaman yang sudah terlambat tidak dapat diperpanjang.');
        }

        if ($loan->jumlah_perpanjangan >= $rules['max_perpanjangan']) {
            throw new \DomainException("Batas maksimal perpanjangan ({$rules['max_perpanjangan']} kali) sudah tercapai.");
        }

        if (!$rules['allow_pinjam_denda']) {
            $hasUnpaidFine = DendaPembayaran::where('anggota_id', $loan->anggota_id)
                ->where('status_bayar', 'tertunggak')
                ->exists();
            if ($hasUnpaidFine) {
                throw new \DomainException('Lunasi tagihan denda tertunggak sebelum memperpanjang pinjaman.');
            }
        }

        $newDue = Carbon::parse($loan->jatuh_tempo)->addDays($rules['lama_pinjam_default'])->toDateString();
        $loan->update([
            'jatuh_tempo' => $newDue,
            'jumlah_perpanjangan' => $loan->jumlah_perpanjangan + 1,
        ]);

        return $loan->fresh();
    }

    public function processReturn(Peminjaman $loan, string $kondisiBuku, int $staffUserId, ?string $catatan = null): array
    {
        return DB::transaction(function () use ($loan, $kondisiBuku, $staffUserId, $catatan) {
            $locked = Peminjaman::with(['buku', 'anggota.user'])->lockForUpdate()->findOrFail($loan->id);
            if ($locked->status === 'kembali' || Pengembalian::where('peminjaman_id', $locked->id)->exists()) {
                throw new \DomainException('Transaksi peminjaman ini sudah dikembalikan sebelumnya.');
            }

            $today = Carbon::today();
            $fineCalc = $this->calculateFine($locked, $kondisiBuku, $today);
            $kodeKembali = $this->nextUniqueCode(Pengembalian::class, 'kode_pengembalian', 'PG-', 4);

            $pengembalian = Pengembalian::create([
                'kode_pengembalian' => $kodeKembali,
                'peminjaman_id' => $locked->id,
                'petugas_id' => $staffUserId,
                'tgl_dikembalikan' => $today->toDateString(),
                'hari_terlambat' => $fineCalc['hari_terlambat'],
                'kondisi_buku' => $kondisiBuku,
                'denda_terlambat' => $fineCalc['denda_terlambat'],
                'denda_kondisi' => $fineCalc['denda_kondisi'],
                'total_denda' => $fineCalc['total_denda'],
                'catatan_pemeriksaan' => $catatan,
            ]);

            $locked->update([
                'status' => 'kembali',
                'tgl_kembali_aktual' => $today->toDateString(),
            ]);

            if ($locked->buku) {
                $buku = Buku::lockForUpdate()->find($locked->buku_id);
                if ($buku) {
                    if ($buku->stok_dipinjam > 0) {
                        $buku->decrement('stok_dipinjam');
                    }
                    if ($kondisiBuku === 'baik') {
                        $buku->increment('stok_tersedia');
                        $buku->update(['status' => 'tersedia']);
                    } else {
                        $buku->increment('stok_rusak');
                        $buku->refresh();
                        if ($buku->stok_tersedia <= 0) {
                            $buku->update(['status' => $kondisiBuku === 'hilang' ? 'hilang' : 'rusak']);
                        }
                    }
                }
            }

            $denda = null;
            if ($fineCalc['total_denda'] > 0) {
                $noKuitansi = $this->nextUniqueCode(DendaPembayaran::class, 'no_kuitansi', 'DN-', 4);
                $denda = DendaPembayaran::create([
                    'no_kuitansi' => $noKuitansi,
                    'pengembalian_id' => $pengembalian->id,
                    'anggota_id' => $locked->anggota_id,
                    'petugas_id' => $staffUserId,
                    'total_tagihan' => $fineCalc['total_denda'],
                    'status_bayar' => 'tertunggak',
                ]);
            }

            return [
                'pengembalian' => $pengembalian,
                'denda' => $denda,
                'total_denda' => $fineCalc['total_denda'],
            ];
        });
    }

    public function payFine(DendaPembayaran $denda, float $uangDiterima, string $metodeBayar = 'tunai'): DendaPembayaran
    {
        if ($denda->status_bayar === 'lunas') {
            throw new \DomainException('Tagihan denda ini sudah lunas sebelumnya.');
        }

        if ($uangDiterima < (float) $denda->total_tagihan) {
            throw new \DomainException('Nominal uang diterima kurang dari total tagihan denda.');
        }

        $method = strtolower($metodeBayar);
        if (str_contains($method, 'qris')) {
            $normalizedMethod = 'qris_dinamis';
        } elseif (str_contains($method, 'transfer')) {
            $normalizedMethod = 'transfer';
        } else {
            $normalizedMethod = 'tunai';
        }

        $kembalian = $uangDiterima - (float) $denda->total_tagihan;

        $denda->update([
            'uang_diterima' => $uangDiterima,
            'uang_kembalian' => $kembalian,
            'metode_bayar' => $normalizedMethod,
            'status_bayar' => 'lunas',
            'tgl_bayar' => now(),
        ]);

        return $denda->fresh();
    }

    public function nextUniqueCode(string $modelClass, string $column, string $prefix, int $pad = 4): string
    {
        $nextNum = ($modelClass::max('id') ?? 0) + 1;
        $code = $prefix . str_pad((string) $nextNum, $pad, '0', STR_PAD_LEFT);
        while ($modelClass::where($column, $code)->exists()) {
            $nextNum++;
            $code = $prefix . str_pad((string) $nextNum, $pad, '0', STR_PAD_LEFT);
        }
        return $code;
    }
}
