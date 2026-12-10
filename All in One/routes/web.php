<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BukuController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PetugasPortalController;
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
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', [AuthController::class, 'logout']); // Fallback GET logout

// Admin & Staff Dashboard Routes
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

Route::get('/data-petugas', [PetugasController::class, 'index'])->name('petugas.index');
Route::post('/data-petugas', [PetugasController::class, 'store'])->name('petugas.store');
Route::post('/data-petugas/reset-password', [PetugasController::class, 'resetPassword'])->name('petugas.reset-password');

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

// Petugas Operational Portal Routes (Libro Space)
Route::get('/petugas', [PetugasPortalController::class, 'index'])->name('petugas.portal');
Route::get('/web-petugas', [PetugasPortalController::class, 'index'])->name('web-petugas');
Route::post('/petugas/update-avatar', [PetugasPortalController::class, 'updateAvatar'])->name('petugas.update-avatar');
Route::post('/petugas/api/book', [PetugasPortalController::class, 'saveBook']);
Route::post('/petugas/api/member', [PetugasPortalController::class, 'saveMember']);
Route::post('/petugas/api/loan', [PetugasPortalController::class, 'saveLoan']);
Route::post('/petugas/api/return', [PetugasPortalController::class, 'saveReturn']);
Route::post('/petugas/api/fine', [PetugasPortalController::class, 'payFine']);
Route::post('/petugas/api/staff', [PetugasPortalController::class, 'saveStaff']);

// Penjaga Operational Portal Routes (Libro Space)
Route::get('/penjaga', [PenjagaPortalController::class, 'index'])->name('penjaga.portal');
Route::get('/web-penjaga', [PenjagaPortalController::class, 'index'])->name('web-penjaga');
Route::post('/penjaga/update-avatar', [PenjagaPortalController::class, 'updateAvatar'])->name('penjaga.update-avatar');
Route::post('/penjaga/api/book', [PenjagaPortalController::class, 'saveBook']);
Route::post('/penjaga/api/member', [PenjagaPortalController::class, 'saveMember']);
Route::post('/penjaga/api/loan', [PenjagaPortalController::class, 'saveLoan']);
Route::post('/penjaga/api/return', [PenjagaPortalController::class, 'saveReturn']);
Route::post('/penjaga/api/fine', [PenjagaPortalController::class, 'payFine']);
Route::post('/penjaga/api/staff', [PenjagaPortalController::class, 'saveStaff']);

// Anggota Portal Routes (Libro Space)
Route::get('/anggota-portal', [AnggotaPortalController::class, 'index'])->name('anggota.portal');
Route::get('/portal-anggota', [AnggotaPortalController::class, 'index']);
Route::get('/web-anggota', [AnggotaPortalController::class, 'index'])->name('web-anggota');
Route::get('/anggota/portal', [AnggotaPortalController::class, 'index']);
Route::post('/anggota/update-avatar', [AnggotaPortalController::class, 'updateAvatar'])->name('anggota.update-avatar');
Route::post('/anggota/api/extend', [AnggotaPortalController::class, 'extendLoan']);
Route::post('/anggota/api/profile', [AnggotaPortalController::class, 'saveProfile']);
