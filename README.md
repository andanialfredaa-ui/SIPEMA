<<<<<<< HEAD
# SIPEMA — Sistem Peminjaman & Inventaris Barang Kantor

Aplikasi Laravel 12 dengan 3 role: **Admin Sarpras**, **Manager**, dan **Pegawai**.
Alur: Pegawai mengajukan → Manager menyetujui/menolak → Admin menyerahkan barang → Admin menerima pengembalian.

## Cara menjalankan (XAMPP / MySQL)

```bash
composer install
php artisan config:clear
php artisan migrate          # menambah 6 tabel baru + kolom baru di users & barang (data lama aman)
php artisan db:seed          # akun, barang, dan contoh transaksi demo (aman dijalankan ulang)
php artisan storage:link     # agar foto barang tampil
php artisan serve            # buka http://127.0.0.1:8000
```

Mulai dari nol: ganti `migrate` dengan `php artisan migrate:fresh --seed`.
Pastikan `.env` memakai database `sipema_baru` (MySQL) yang sudah dibuat di phpMyAdmin.

**Akun demo** (kata sandi semua: `Sipema123!`)

| Role | Email |
|---|---|
| Admin Sarpras | admin.sarpras@sipema.ac.id |
| Manager | budi.manager@sipema.ac.id |
| Pegawai | rian.pegawai@sipema.ac.id · sari.pegawai@… · agus.pegawai@… |

## Peta halaman

| # | Halaman | Role | URL |
|---|---|---|---|
| 0 | Login / Daftar | Semua | `/login`, `/register` |
| 1 | Katalog + form peminjaman | Publik / Pegawai | `/`, `/peminjaman/buat` |
| 2 | Panel approval | Manager | `/manager/approval` |
| 3 | Master data barang | Admin | `/admin/barang` |
| 4 | Detail barang + riwayat stok + peminjaman barang | Semua (riwayat: login) | `/barang/{id}` |
| 5 | Detail peminjaman + tracking | Sesuai hak | `/peminjaman/{id}` |
| 6 | Tambah / ubah barang baru | Admin | `/admin/barang/create`, `/admin/barang/{id}/edit` |
| 7 | Notifikasi + pusat aktivitas | Semua | `/notifikasi`, `/aktivitas` |
| 8 | Master kategori barang (CRUD) | Admin | `/admin/kategori` |
| 9 | Transaksi serah terima | Admin | `/admin/serah-terima` |
| 10 | Transaksi pengembalian | Admin | `/admin/pengembalian` |

Daftar peminjaman: `/peminjaman` (pegawai hanya miliknya; manager & admin semua).

## Aturan bisnis (semuanya di `app/Services/PeminjamanService.php`)

```
pending ──setujui──► approved ──serahkan──► dipinjam ──kembalikan──► selesai
   │──tolak (alasan wajib)──► rejected
   └──batal (hanya pemohon, hanya saat pending)──► dibatalkan
```

* Stok **tidak** berkurang saat pengajuan atau persetujuan — hanya saat Admin mencatat **penyerahan**.
* Penyerahan gagal (dan tidak mengubah data apa pun) bila stok sudah tidak cukup.
* Pengembalian per barang: **baik / rusak** → kembali ke stok; **hilang** → keluar dari `stok_total`.
* Setiap perubahan status menulis `riwayat_status`, `log_aktivitas`, `notifikasi`, dan (bila stok berubah) `stok_mutasi`, dalam satu transaksi database.
* Kategori yang masih dipakai barang tidak bisa dihapus.
* Barang yang pernah dipinjam tidak bisa dihapus (riwayat terjaga) — nonaktifkan lewat menu Ubah.
* `barang.stok` = stok **tersedia**; `barang.stok_total` = seluruh unit milik kantor.

## Notifikasi jatuh tempo

```bash
php artisan sipema:cek-jatuh-tempo     # manual
php artisan schedule:work              # otomatis tiap 07:00 saat development
```

Mengirim pengingat H-1/hari-H dan peringatan terlambat (maksimal sekali per hari per peminjaman).

## Tabel baru

`peminjaman`, `peminjaman_detail`, `stok_mutasi`, `riwayat_status`, `notifikasi`, `log_aktivitas`
(+ kolom `divisi`, `no_hp`, `last_login_at` di `users`; `stok_total`, `foto`, `is_active`, `created_by` di `barang`).

## Pengujian

```bash
php artisan test
```

15 feature test mencakup alur lengkap, validasi, otorisasi tiap role, CRUD barang & kategori, halaman serah terima/pengembalian, notifikasi, dan command jatuh tempo.
=======
# SIPEMA
SIPEMA adalah aplikasi berbasis web yang dirancang untuk mengelola inventaris aset atau barang kantor serta memfasilitasi proses pengajan dan persetujuan (approval) peminjaman barang secara digital. 
>>>>>>> origin/main
