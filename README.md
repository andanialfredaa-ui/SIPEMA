# SIPEMA
## Sistem Peminjaman dan Inventaris Barang Kantor

SIPEMA adalah aplikasi berbasis web yang dirancang untuk mengelola inventaris aset atau barang kantor serta memfasilitasi proses pengajuan dan persetujuan (approval) peminjaman barang secara digital.

## Fitur Utama
- Login dan autentikasi pengguna.
- Hak akses berdasarkan role (Admin, Manager, dan Pegawai).
- Pengelolaan data barang dan kategori.
- Pengelolaan lokasi penyimpanan.
- Pengajuan dan persetujuan peminjaman barang.
- Laporan kerusakan barang.
- Laporan rekapitulasi peminjaman.

## Teknologi yang Digunakan
- Laravel 12
- PHP 8.3
- PostgreSQL
- Blade
- HTML, CSS, dan JavaScript
- Laragon
- PHPUnit

## Persyaratan Sistem
- PHP 8.3 atau lebih baru
- Composer
- PostgreSQL
- Laragon

## Cara Menjalankan Aplikasi

1. Clone repository SIPEMA.
2. Masuk ke direktori proyek:
   ```bash
   cd SIPEMA
   ```
3. Install dependency:
   ```bash
   composer install
   ```
4. Salin file konfigurasi:
   ```bash
   copy .env.example .env
   ```
5. Buat database PostgreSQL dengan nama `sipema`.
6. Atur koneksi database PostgreSQL pada file `.env`.
7. Generate application key:
   ```bash
   php artisan key:generate
   ```
8. Jalankan migration:
   ```bash
   php artisan migrate --seed
   ```
9. Jalankan aplikasi:
   ```bash
   php artisan serve
   ```
10. Buka `http://127.0.0.1:8000` pada browser.

## Pengujian
Pengujian fitur aplikasi dilakukan menggunakan PHPUnit dengan perintah:

```bash
php artisan test
```

## Dokumentasi
Dokumentasi proyek meliputi:
- ERD (Entity Relationship Diagram).
- Matriks Hak Akses.
- Dokumentasi pengujian fitur.

