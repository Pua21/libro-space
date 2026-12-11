<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Penjaga;

class PenjagaSeeder extends Seeder
{
    /**
     * Seeder Akun & Profil Role Penjaga.
     */
    public function run()
    {
        $now = now();

        $penjagaUser = User::firstOrCreate(
            ['email' => 'penjaga.demo@example.test'],
            [
                'name' => 'Penjaga Demo',
                'username' => 'penjaga_demo',
                'password' => Hash::make('Penjaga2026!'),
                'role' => 'penjaga',
                'avatar' => 'images/avatar-budi.png',
                'status' => 'aktif',
                'last_login_at' => $now,
            ]
        );

        Penjaga::firstOrCreate(
            ['user_id' => $penjagaUser->id],
            [
                'nip' => 'PNJ-DEMO-001',
                'jabatan' => 'Penjaga Meja Sirkulasi',
                'divisi' => 'Sirkulasi & Layanan',
                'no_telepon' => '0215550124',
            ]
        );
    }
}
