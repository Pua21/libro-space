<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BukuController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\PenjagaController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PenjagaPortalController;
use App\Http\Controllers\AnggotaPortalController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1')->name('login.post');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Admin Dashboard & Management Routes (Role: admin)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/data-buku', [BukuController::class, 'index'])->name('buku.index');
    Route::post('/data-buku', [BukuController::class, 'store'])->name('buku.store');
    Route::put('/data-buku/{id}', [BukuController::class, 'update'])->name('buku.update');
    Route::delete('/data-buku/{id}', [BukuController::class, 'destroy'])->name('buku.destroy');

    Route::get('/data-master', [MasterController::class, 'index'])->name('master.index');
    Route::post('/data-master', [MasterController::class, 'store'])->name('master.store');
    Route::put('/data-master/{id}', [MasterController::class, 'update'])->name('master.update');
    Route::delete('/data-master/{id}', [MasterController::class, 'destroy'])->name('master.destroy');

    Route::get('/data-anggota', [AnggotaController::class, 'index'])->name('anggota.index');
    Route::post('/data-anggota', [AnggotaController::class, 'store'])->name('anggota.store');
    Route::patch('/data-anggota/{id}/status', [AnggotaController::class, 'toggleStatus'])->name('anggota.toggle-status');

    Route::get('/data-penjaga', [PenjagaController::class, 'index'])->name('penjaga.index');
    Route::post('/data-penjaga', [PenjagaController::class, 'store'])->name('penjaga.store');
    Route::post('/data-penjaga/reset-password', [PenjagaController::class, 'resetPassword'])->name('penjaga.reset-password');

    Route::get('/data-peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::post('/data-peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
    Route::put('/data-peminjaman/{id}', [PeminjamanController::class, 'update'])->name('peminjaman.update');

    Route::get('/pengembalian-denda', [PengembalianController::class, 'index'])->name('pengembalian.index');
    Route::post('/pengembalian-denda', [PengembalianController::class, 'store'])->name('pengembalian.store');
    Route::post('/pengembalian-denda/bayar', [PengembalianController::class, 'payFine'])->name('pengembalian.pay');

    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log.index');

    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
    Route::post('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');

    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');
    Route::post('/profil/avatar', [ProfilController::class, 'updateAvatar'])->name('profil.avatar');
});

// Penjaga Operational Portal Routes (Role: penjaga, admin)
Route::middleware(['auth', 'role:penjaga,admin'])->group(function () {
    Route::get('/penjaga', [PenjagaPortalController::class, 'index'])->name('penjaga.portal');
    Route::get('/web-penjaga', [PenjagaPortalController::class, 'index'])->name('web-penjaga');
    Route::get('/penjaga/api/state', [PenjagaPortalController::class, 'state'])->name('penjaga.api.state');
    Route::post('/penjaga/update-avatar', [PenjagaPortalController::class, 'updateAvatar'])->name('penjaga.update-avatar');
    Route::post('/penjaga/api/book', [PenjagaPortalController::class, 'saveBook']);
    Route::post('/penjaga/api/member', [PenjagaPortalController::class, 'saveMember']);
    Route::post('/penjaga/api/loan', [PenjagaPortalController::class, 'saveLoan']);
    Route::post('/penjaga/api/extend', [PenjagaPortalController::class, 'extendLoan']);
    Route::post('/penjaga/api/return', [PenjagaPortalController::class, 'saveReturn']);
    Route::post('/penjaga/api/fine', [PenjagaPortalController::class, 'payFine']);
    Route::post('/penjaga/api/staff', [PenjagaPortalController::class, 'saveStaff']);
});

// Anggota Portal Routes (Role: anggota, admin)
Route::middleware(['auth', 'role:anggota,admin'])->group(function () {
    Route::get('/anggota-portal', [AnggotaPortalController::class, 'index'])->name('anggota.portal');
    Route::get('/portal-anggota', [AnggotaPortalController::class, 'index']);
    Route::get('/web-anggota', [AnggotaPortalController::class, 'index'])->name('web-anggota');
    Route::get('/anggota/portal', [AnggotaPortalController::class, 'index']);
    Route::get('/anggota/api/state', [AnggotaPortalController::class, 'state'])->name('anggota.api.state');
    Route::post('/anggota/update-avatar', [AnggotaPortalController::class, 'updateAvatar'])->name('anggota.update-avatar');
    Route::post('/anggota/api/extend', [AnggotaPortalController::class, 'extendLoan']);
    Route::post('/anggota/api/profile', [AnggotaPortalController::class, 'saveProfile']);
    Route::post('/anggota/api/password', [AnggotaPortalController::class, 'updatePassword']);
});
