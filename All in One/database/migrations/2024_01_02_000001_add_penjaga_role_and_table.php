<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'petugas', 'penjaga', 'anggota') NOT NULL DEFAULT 'anggota'");
        }

        Schema::create('penjaga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->string('nip', 30)->unique()->nullable();
            $table->string('jabatan', 100)->default('Penjaga Perpustakaan');
            $table->string('divisi', 100)->default('Sirkulasi & Layanan');
            $table->string('no_telepon', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('penjaga');
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'petugas', 'anggota') NOT NULL DEFAULT 'anggota'");
        }
    }
};
