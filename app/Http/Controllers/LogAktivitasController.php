<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\LogAktivitas;

class LogAktivitasController extends Controller
{
    public function index(Request $request)
    {
        $logs = LogAktivitas::with('user')->orderByDesc('created_at')->take(50)->get();

        $timeline = [];
        foreach ($logs as $log) {
            $date = $log->created_at ? $log->created_at : now();
            if ($date->isToday()) {
                $group = 'HARI INI (' . strtoupper($date->format('d M Y')) . ')';
            } elseif ($date->isYesterday()) {
                $group = 'KEMARIN (' . strtoupper($date->format('d M Y')) . ')';
            } else {
                $group = strtoupper($date->format('d M Y'));
            }

            $aksiLabel = $log->aksi === 'Login_Keamanan' ? 'Login / Keamanan' : $log->aksi;
            $aksiType = match ($log->aksi) {
                'Tambah' => 'success',
                'Ubah' => 'warning',
                'Hapus' => 'danger',
                default => 'info',
            };
            $highlightType = match ($log->aksi) {
                'Hapus' => 'danger',
                'Login_Keamanan' => 'none',
                default => 'bold',
            };

            $timeline[$group][] = [
                'aksi' => $aksiLabel,
                'aksi_type' => $aksiType,
                'modul' => $log->modul,
                'waktu' => $date->format('H:i') . ' WIB',
                'device' => $log->device_info ?: ('Web (' . ($log->ip_address ?? '127.0.0.1') . ')'),
                'user' => $log->nama_user ?: ($log->user->name ?? 'Sistem'),
                'avatar' => $log->user->avatar ?? 'images/avatar-admin.png',
                'deskripsi' => $log->deskripsi,
                'target' => $log->target ?? '',
                'highlight_type' => $highlightType,
                'bulan' => $date->format('m'),
                'tahun' => $date->format('Y'),
            ];
        }

        if (empty($timeline)) {
            $timeline = [
                'HARI INI (' . strtoupper(now()->format('d M Y')) . ')' => [
                    [
                        'aksi' => 'Login / Keamanan',
                        'aksi_type' => 'info',
                        'modul' => 'Autentikasi',
                        'waktu' => now()->format('H:i') . ' WIB',
                        'device' => 'Web Client',
                        'user' => 'Admin Perpustakaan',
                        'avatar' => 'images/avatar-admin.png',
                        'deskripsi' => 'sistem siap digunakan dan terhubung ke database',
                        'target' => 'Libro Space v2.0',
                        'highlight_type' => 'bold',
                        'bulan' => now()->format('m'),
                        'tahun' => now()->format('Y')
                    ]
                ]
            ];
        }

        $topUserRows = LogAktivitas::select('nama_user', DB::raw('COUNT(*) as total_aksi'))
            ->groupBy('nama_user')
            ->orderByDesc('total_aksi')
            ->take(3)
            ->get();

        $topUsers = $topUserRows->values()->map(function ($row, $idx) {
            return [
                'rank' => $idx + 1,
                'nama' => $row->nama_user,
                'role' => 'Pengguna Sistem',
                'aksi' => $row->total_aksi,
                'avatar' => null,
            ];
        })->toArray();

        $totalAll = max(1, LogAktivitas::count());
        $tambahCount = LogAktivitas::where('aksi', 'Tambah')->count();
        $ubahCount = LogAktivitas::where('aksi', 'Ubah')->count();
        $hapusCount = LogAktivitas::where('aksi', 'Hapus')->count();
        $loginCount = LogAktivitas::where('aksi', 'Login_Keamanan')->count();

        $stats = [
            'total' => number_format(LogAktivitas::count(), 0, ',', '.'),
            'tambah' => ['val' => $tambahCount, 'pct' => round(($tambahCount / $totalAll) * 100) . '%'],
            'ubah' => ['val' => $ubahCount, 'pct' => round(($ubahCount / $totalAll) * 100) . '%'],
            'hapus' => ['val' => $hapusCount, 'pct' => round(($hapusCount / $totalAll) * 100) . '%'],
            'login' => ['val' => $loginCount, 'pct' => round(($loginCount / $totalAll) * 100) . '%'],
        ];

        return view('log.index', compact('timeline', 'topUsers', 'stats'));
    }
}
