<p align="center">
  <img src="docs/logo-libro-space.svg" alt="Libro Space Logo" width="420">
</p>

<p align="center">
  <strong>Sistem Informasi Manajemen Perpustakaan Terpadu (Admin • Penjaga • Anggota)</strong><br>
  Terintegrasi secara <em>real-time</em> dalam satu basis data MySQL dengan kontrol akses berbasis peran (RBAC).
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/Laravel-9.52-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 9">
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Tailwind_CSS-3.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS">
  <img src="https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" alt="JavaScript">
  <img src="https://img.shields.io/badge/PHPUnit-Passing-10B981?style=for-the-badge" alt="PHPUnit">
</p>

---

## Tentang Proyek

**Libro Space** adalah aplikasi web manajemen perpustakaan yang menyatukan tiga portal layanan dalam satu sistem terpadu:
- **Portal Administrator** untuk pengelolaan koleksi, data master, anggota, penjaga, konfigurasi aturan sirkulasi, laporan, dan audit aktivitas.
- **Portal Penjaga Sirkulasi** untuk layanan meja perpustakaan (peminjaman dengan **Scan QR**, perpanjangan, pengembalian, denda, dan laporan harian).
- **Portal Anggota (Pemustaka)** untuk pencarian katalog OPAC, pemantauan pinjaman aktif, perpanjangan mandiri, notifikasi jatuh tempo/denda, dan kartu anggota digital.

---

## Bahasa & Teknologi yang Digunakan

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP 8.1+, Laravel Framework 9.52, Service Layer (`SirkulasiService`) |
| **Database** | MySQL (Migrasi & Seeder Eloquent ORM) |
| **Frontend** | Blade Templates, Vanilla JavaScript (ES6+), Tailwind CSS, Bootstrap Icons, Material Symbols / SVG |
| **Keamanan & Testing** | Role-Based Access Control (`RoleMiddleware`), CSRF Protection, Anti-IDOR, PHPUnit Feature Tests |

---

## Fitur Utama per Peran

1. **Administrator (`/dashboard`)**
   - Statistik perpustakaan & grafik sirkulasi bulanan secara *real-time*
   - Manajemen **Data Buku**, **Data Master** (Kategori, Pengarang, Penerbit, Rak), **Data Anggota**, dan **Data Penjaga**
   - Pencatatan & koreksi **Peminjaman**, **Pengembalian & Denda**
   - **Pengaturan Sistem** dinamis (lama pinjam, batas buku, batas perpanjangan, *grace period*, tarif denda)
   - **Laporan** multi-tab & **Log Aktivitas** keamanan

2. **Penjaga Sirkulasi (`/penjaga`)**
   - Pencarian cepat katalog buku & data anggota
   - Peminjaman baru dengan dukungan **Scan QR Kartu Anggota**
   - Perpanjangan pinjaman, proses pengembalian (Baik / Rusak Ringan / Rusak Berat / Hilang), & pelunasan denda
   - Laporan harian & ekspor CSV

3. **Anggota Pemustaka (`/anggota-portal`)**
   - Beranda ringkasan, Katalog OPAC, Detail Buku, & ketersediaan stok *real-time*
   - Pinjaman Aktif, Riwayat Peminjaman, Denda, & Perpanjangan Mandiri
   - Notifikasi jatuh tempo/keterlambatan/denda, Edit Profil, Ubah Kata Sandi, & Kartu Anggota Digital

---

## Struktur Repository & Aturan Branch

- **`main`** — Branch rilis final / versi stabil siap presentasi atau produksi.
- **`develop`** — Branch integrasi pengembangan aktif sebelum masuk ke `main`.
- **`feature/*`** — Branch pembuatan fitur baru atau perbaikan yang masih dikerjakan (dibuat dari `develop`).
- **`All in One/`** — Direktori aplikasi Laravel utama yang aktif.

### Yang Tidak Boleh Di-upload ke GitHub (`.gitignore`)
- File environment rahasia (`.env`, `.env.production`) yang berisi password database atau `APP_KEY`
- Folder dependensi ter-generate (`vendor/`, `node_modules/`)
- File log, cache lokal, dan folder sementara IDE (`storage/logs/*.log`, `agy-fast/`, `.vscode/`, `.idea/`)
- Dump SQL produksi yang memuat data kredensial asli

---

## Cara Menjalankan Secara Lokal

1. Masuk ke folder aplikasi utama:
   ```bash
   cd "All in One"
   ```
2. Salin `.env.example` menjadi `.env`, lalu sesuaikan koneksi MySQL lokal Anda (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
3. Install dependensi & generate application key:
   ```bash
   composer install
   php artisan key:generate
   ```
4. Jalankan migrasi & seeder database:
   ```bash
   php artisan migrate:fresh --seed
   ```
5. Jalankan server lokal & buka `http://127.0.0.1:8000`:
   ```bash
   php artisan serve
   ```
6. Jalankan pengujian otomatis:
   ```bash
   php artisan test
   ```

---

## Tim Pengembang

- **Varely** — Modul Administrator & Manajemen Data
- **Rafael Rico** — Modul Penjaga & Layanan Sirkulasi
- **Pua21 (Ignatius Papuandri M)** — Modul Anggota, Autentikasi, RBAC, & Integrasi Repository
