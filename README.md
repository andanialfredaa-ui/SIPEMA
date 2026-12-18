
# SIPEMA — Sistem Peminjaman dan Inventaris Barang Kantor

SIPEMA adalah aplikasi berbasis web menggunakan Laravel 12 untuk mengelola inventaris barang kantor serta memfasilitasi proses pengajuan, persetujuan, penyerahan, dan pengembalian barang secara digital.

Aplikasi memiliki tiga role pengguna: **Admin Sarpras, Manager, dan Pegawai**.

## Fitur Utama

- Login dan autentikasi pengguna.
- Hak akses berdasarkan role (Admin, Manager, dan Pegawai).
- Pengelolaan data barang dan kategori.
- Pengelolaan lokasi penyimpanan.
- Pengajuan dan persetujuan peminjaman barang.
- Transaksi serah terima barang.
- Transaksi pengembalian barang.
- Laporan kerusakan barang.
- Laporan rekapitulasi peminjaman.
- Notifikasi dan riwayat aktivitas.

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

8. Jalankan migration dan seeder:

   ```bash
   php artisan migrate --seed
   ```

9. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

10. Buka `http://127.0.0.1:8000` pada browser.

## Alur Peminjaman

Pegawai mengajukan peminjaman → Manager menyetujui atau menolak → Admin menyerahkan barang → Admin menerima pengembalian.

## Aturan Bisnis

- Stok barang berkurang saat proses penyerahan.
- Pengembalian barang dicatat berdasarkan kondisi barang.
- Pengajuan dan persetujuan peminjaman tidak langsung mengurangi stok.
- Setiap perubahan status peminjaman dicatat dalam riwayat aktivitas.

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