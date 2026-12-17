# MATRIKS HAK AKSES SIPEMA

Matriks hak akses menjelaskan pembagian wewenang setiap pengguna berdasarkan role dalam aplikasi SIPEMA.

Keterangan:
- ✓ : Memiliki akses
- ✗ : Tidak memiliki akses

| No | Fitur | Admin | Manager | Pegawai |
|---|---|:---:|:---:|:---:|
| 1 | Melihat katalog barang | ✓ | ✓ | ✓ |
| 2 | Login dan logout | ✓ | ✓ | ✓ |
| 3 | Melihat dashboard | ✓ | ✓ | ✓ |
| 4 | Mengelola data barang (CRUD) | ✓ | ✗ | ✗ |
| 5 | Mengelola lokasi penyimpanan (CRUD) | ✓ | ✗ | ✗ |
| 6 | Melihat daftar peminjaman | ✗ | ✓ | ✓ |
| 7 | Mengajukan peminjaman barang | ✗ | ✗ | ✓ |
| 8 | Menyetujui atau menolak peminjaman | ✗ | ✓ | ✗ |
| 9 | Membuat laporan kerusakan | ✗ | ✗ | ✓ |
| 10 | Melihat laporan kerusakan | ✓ | ✓ | ✓ |
| 11 | Memperbarui status laporan kerusakan | ✓ | ✗ | ✗ |
| 12 | Melihat laporan rekap peminjaman | ✓ | ✓ | ✗ |
| 13 | Mengakses halaman admin | ✓ | ✗ | ✗ |

## Keterangan Hak Akses

### 1. Admin
- Mengelola data barang.
- Mengelola lokasi penyimpanan.
- Melihat seluruh laporan kerusakan.
- Memperbarui status laporan kerusakan.
- Melihat laporan rekap peminjaman.
- Mengakses halaman admin.

### 2. Manager
- Melihat daftar pengajuan peminjaman.
- Menyetujui atau menolak pengajuan peminjaman.
- Melihat laporan kerusakan.
- Melihat laporan rekap peminjaman.

### 3. Pegawai
- Melihat katalog barang.
- Mengajukan peminjaman barang.
- Melihat daftar peminjaman miliknya.
- Membuat laporan kerusakan.
- Melihat daftar laporan kerusakan.

## Catatan
Hak akses diterapkan menggunakan autentikasi Laravel dan middleware CheckRole untuk membatasi akses berdasarkan role pengguna.