<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Concerns\LogsActivity;
use App\Models\PengaturanSistem;

class PengaturanController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $settings = [
            'lama_pinjam' => PengaturanSistem::getVal('lama_pinjam_default', 7),
            'max_buku' => PengaturanSistem::getVal('max_buku_pinjam', 3),
            'max_perpanjangan' => PengaturanSistem::getVal('max_perpanjangan', 2),
            'grace_period' => PengaturanSistem::getVal('grace_period', 1),
            'allow_pinjam_denda' => PengaturanSistem::getVal('allow_pinjam_denda', false),
            'denda_harian' => number_format((int) PengaturanSistem::getVal('denda_harian', 1000), 0, ',', '.'),
            'denda_rusak_ringan' => number_format((int) PengaturanSistem::getVal('denda_rusak_ringan', 50000), 0, ',', '.'),
            'denda_hilang' => number_format((int) PengaturanSistem::getVal('denda_hilang', 100000), 0, ',', '.'),
            'notifikasi_wa' => PengaturanSistem::getVal('notifikasi_wa', true),
            'terakhir_update' => 'Tersinkronisasi dengan Database'
        ];

        return view('pengaturan.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'lama_pinjam' => 'required|integer|min:1|max:90',
            'max_buku' => 'required|integer|min:1|max:20',
            'max_perpanjangan' => 'required|integer|min:0|max:10',
            'grace_period' => 'required|integer|min:0|max:14',
            'allow_pinjam_denda' => 'required|boolean',
            'denda_harian' => 'required|numeric|min:0',
            'denda_rusak_ringan' => 'required|numeric|min:0',
            'denda_hilang' => 'required|numeric|min:0',
            'notifikasi_wa' => 'required|boolean',
        ]);

        $userId = Auth::id() ?? session('authenticated_user.id');

        $map = [
            'lama_pinjam_default' => ['val' => (string) $validated['lama_pinjam'], 'type' => 'integer'],
            'max_buku_pinjam' => ['val' => (string) $validated['max_buku'], 'type' => 'integer'],
            'max_perpanjangan' => ['val' => (string) $validated['max_perpanjangan'], 'type' => 'integer'],
            'grace_period' => ['val' => (string) $validated['grace_period'], 'type' => 'integer'],
            'allow_pinjam_denda' => ['val' => $validated['allow_pinjam_denda'] ? '1' : '0', 'type' => 'boolean'],
            'denda_harian' => ['val' => (string) (int) $validated['denda_harian'], 'type' => 'integer'],
            'denda_rusak_ringan' => ['val' => (string) (int) $validated['denda_rusak_ringan'], 'type' => 'integer'],
            'denda_hilang' => ['val' => (string) (int) $validated['denda_hilang'], 'type' => 'integer'],
            'notifikasi_wa' => ['val' => $validated['notifikasi_wa'] ? '1' : '0', 'type' => 'boolean'],
        ];

        foreach ($map as $key => $cfg) {
            PengaturanSistem::updateOrCreate(
                ['setting_key' => $key],
                [
                    'setting_value' => $cfg['val'],
                    'tipe_data' => $cfg['type'],
                    'updated_by' => $userId,
                ]
            );
        }

        $this->recordActivity('Pengaturan', 'Ubah', 'memperbarui konfigurasi aturan sirkulasi & denda sistem', 'Pengaturan Sistem');

        return response()->json([
            'success' => true,
            'message' => 'Seluruh pengaturan sistem berhasil disimpan ke database.'
        ]);
    }
}
