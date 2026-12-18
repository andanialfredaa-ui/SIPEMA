```mermaid
erDiagram
    ROLES ||--o{ USERS : memiliki
    USERS ||--o{ PEMINJAMAN : mengajukan
    USERS ||--o{ PEMINJAMAN : memproses
    USERS ||--o{ LAPORAN_KERUSAKAN : melaporkan
    KATEGORI ||--o{ BARANG : memiliki
    BARANG ||--o{ PEMINJAMAN : dipinjam
    BARANG ||--o{ LAPORAN_KERUSAKAN : dilaporkan

    ROLES {
        bigint id PK
        varchar nama
    }

    USERS {
        bigint id PK
        bigint role_id FK
        varchar name
        varchar email
        varchar password
        varchar status_akun
    }

    KATEGORI {
        bigint id PK
        varchar nama_kategori
        text deskripsi
    }

    BARANG {
        bigint id PK
        bigint kategori_id FK
        varchar kode_aset
        varchar nama_barang
        int stok
        varchar kondisi_fisik
        varchar lokasi_penyimpanan
        text spesifikasi
    }

    PEMINJAMAN {
        bigint id PK
        bigint user_id FK
        bigint barang_id FK
        bigint diproses_oleh FK
        int jumlah
        date tanggal_pinjam
        date tanggal_kembali
        varchar status
        text tujuan
    }

    LOKASI_PENYIMPANAN {
        bigint id PK
        varchar kode_lokasi
        varchar nama_lokasi
        varchar gedung
        varchar ruangan
        text deskripsi
    }

    LAPORAN_KERUSAKAN {
        bigint id PK
        bigint barang_id FK
        bigint user_id FK
        varchar judul_laporan
        text deskripsi_kerusakan
        date tanggal_kerusakan
        varchar foto
        varchar status
        text catatan_admin
    }