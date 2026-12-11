<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Auth;
use App\Models\LogAktivitas;

trait LogsActivity
{
    protected function recordActivity(string $modul, string $aksi, string $deskripsi, string $target = '', array $payload = []): void
    {
        try {
            $user = Auth::user();
            $namaUser = $user->name ?? (session('authenticated_user.nama') ?? 'Admin Perpustakaan');
            $userId = $user->id ?? session('authenticated_user.id');

            LogAktivitas::create([
                'user_id' => $userId,
                'nama_user' => $namaUser,
                'modul' => $modul,
                'aksi' => $aksi,
                'deskripsi' => $deskripsi,
                'target' => $target,
                'payload_json' => $payload ?: null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'device_info' => 'Web Client (' . request()->ip() . ')',
                'integrity_hash' => hash('sha256', ($userId ?? 0) . $modul . $aksi . now()->toIso8601String()),
            ]);
        } catch (\Exception $e) {
            // Do not fail primary transaction if logging fails
        }
    }
}
