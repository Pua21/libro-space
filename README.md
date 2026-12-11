# Libro Space — Sistem Informasi Perpustakaan Terpadu

Aplikasi manajemen perpustakaan berbasis **Laravel 9** dengan 3 peran pengguna (**Admin**, **Penjaga**, dan **Anggota**) yang saling terintegrasi ke satu database MySQL.

## Struktur Repository

- **`All in One/`** — Aplikasi Laravel utama yang aktif (seluruh controller, model, migrasi, seeder, portal Admin, Portal Penjaga, Portal Anggota, dan PHPUnit test).

## Fitur Utama

1. **Administrator (`/dashboard`)**
   - Ringkasan statistik real-time & grafik sirkulasi bulanan
   - Manajemen Data Buku, Data Master (Kategori, Pengarang, Penerbit, Rak), Data Anggota, dan Data Penjaga
   - Manajemen Peminjaman, Pengembalian & Pembayaran Denda
   - Pengaturan Sistem (lama pinjam, batas buku, batas perpanjangan, *grace period*, tarif denda)
   - Laporan Multi-Tab & Log Aktivitas Keamanan

2. **Penjaga Sirkulasi (`/penjaga`)**
   - Pencarian cepat katalog & anggota (termasuk **Scan QR Kartu Anggota**)
   - Layanan Peminjaman, Perpanjangan, Pengembalian (Baik / Rusak Ringan / Rusak Berat / Hilang), dan Pelunasan Denda
   - Laporan harian & ekspor CSV

3. **Anggota Pemustaka (`/anggota-portal`)**
   - Beranda, Katalog OPAC, Detail Buku, dan ketersediaan stok real-time
   - Pinjaman Aktif, Riwayat Peminjaman, Denda, dan Perpanjangan Mandiri (dengan proteksi IDOR & batas perpanjangan)
   - Notifikasi jatuh tempo/keterlambatan/denda, Profil, Ubah Kata Sandi, serta Kartu Anggota Digital

## Cara Menjalankan Secara Lokal

1. Masuk ke folder aplikasi:
   ```bash
   cd "All in One"
   ```
2. Salin `.env.example` menjadi `.env`, lalu sesuaikan konfigurasi database MySQL (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
3. Install dependensi & generate application key:
   ```bash
   composer install
   php artisan key:generate
   ```
4. Jalankan migrasi & seeder database:
   ```bash
   php artisan migrate:fresh --seed
   ```
5. Jalankan server lokal:
   ```bash
   php artisan serve
   ```
   Akses aplikasi di `http://127.0.0.1:8000`.

## Pengujian Otomatis

```bash
php artisan test
```
