<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('petugas')) {
            $rows = DB::table('petugas')->get();
            foreach ($rows as $row) {
                if (!DB::table('penjaga')->where('user_id', $row->user_id)->exists()) {
                    DB::table('penjaga')->insert([
                        'user_id' => $row->user_id,
                        'nip' => $row->nip,
                        'jabatan' => str_replace('Petugas', 'Penjaga', $row->jabatan ?? 'Penjaga Perpustakaan'),
                        'divisi' => $row->divisi ?? 'Sirkulasi & Layanan',
                        'no_telepon' => $row->no_telepon,
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ]);
                }
            }
            Schema::dropIfExists('petugas');
        }

        DB::table('users')->where('role', 'petugas')->update(['role' => 'penjaga']);
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'penjaga', 'anggota') NOT NULL DEFAULT 'anggota'");
        }
    }

    public function down()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'petugas', 'penjaga', 'anggota') NOT NULL DEFAULT 'anggota'");
        }

        if (!Schema::hasTable('petugas')) {
            Schema::create('petugas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
                $table->string('nip', 30)->unique()->nullable();
                $table->string('jabatan', 100)->default('Petugas Perpustakaan');
                $table->string('divisi', 100)->default('Sirkulasi & Layanan');
                $table->string('no_telepon', 20)->nullable();
                $table->timestamps();
            });
        }
    }
};
