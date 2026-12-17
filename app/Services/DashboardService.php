<?php

namespace App\Services;

use App\Models\{Barang, Kategori, Peminjaman, User};

/** Data dashboard per role (Anggota 2). Hanya membaca data, tidak mengubah apa pun. */
class DashboardService
{
    public const STOK_MENIPIS = 2;

    public function untuk(User $user): array
    {
        return match ($user->role?->nama) {
            'admin' => $this->admin(),
            'manager' => $this->manager(),
            default => $this->pegawai($user),
        };
    }

    private function admin(): array
    {
        $status = Peminjaman::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $terlambat = Peminjaman::where('status', 'dipinjam')->where('tanggal_kembali', '<', today()->toDateString())->count();

        return [
            'peran' => 'admin',
            'stats' => [
                ['Jenis aset', Barang::count(), 'biru'],
                ['Unit tersedia', (int) Barang::sum('stok'), 'hijau'],
                ['Kategori', Kategori::count(), 'biru'],
                ['Menunggu serah terima', (int) ($status['disetujui'] ?? 0), 'kuning'],
                ['Sedang dipinjam', (int) ($status['dipinjam'] ?? 0), 'ungu'],
                ['Terlambat kembali', $terlambat, 'merah'],
            ],
            'antrian' => Peminjaman::with(['pemohon', 'barang'])->where('status', 'disetujui')->orderBy('tanggal_pinjam')->limit(5)->get(),
            'dipinjam' => Peminjaman::with(['pemohon', 'barang'])->where('status', 'dipinjam')->orderBy('tanggal_kembali')->limit(5)->get(),
            'menipis' => Barang::where('stok', '<=', self::STOK_MENIPIS)->orderBy('stok')->orderBy('nama_barang')->limit(6)->get(),
            'menungguManager' => (int) ($status['menunggu'] ?? 0),
        ];
    }

    private function manager(): array
    {
        $status = Peminjaman::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'peran' => 'manager',
            'stats' => [
                ['Menunggu keputusan', (int) ($status['menunggu'] ?? 0), 'kuning'],
                ['Disetujui', (int) ($status['disetujui'] ?? 0) + (int) ($status['dipinjam'] ?? 0) + (int) ($status['dikembalikan'] ?? 0), 'hijau'],
                ['Ditolak', (int) ($status['ditolak'] ?? 0), 'merah'],
                ['Sedang dipinjam', (int) ($status['dipinjam'] ?? 0), 'ungu'],
            ],
            'antrian' => Peminjaman::with(['pemohon', 'barang'])->where('status', 'menunggu')->oldest('id')->limit(5)->get(),
        ];
    }

    private function pegawai(User $user): array
    {
        $status = $user->peminjaman()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $terlambat = $user->peminjaman()->where('status', 'dipinjam')->where('tanggal_kembali', '<', today()->toDateString())->count();

        return [
            'peran' => 'pegawai',
            'stats' => [
                ['Menunggu persetujuan', (int) ($status['menunggu'] ?? 0), 'kuning'],
                ['Siap diambil', (int) ($status['disetujui'] ?? 0), 'biru'],
                ['Sedang dipinjam', (int) ($status['dipinjam'] ?? 0), 'ungu'],
                ['Selesai', (int) ($status['dikembalikan'] ?? 0), 'hijau'],
            ],
            'terlambat' => $terlambat,
            'riwayat' => $user->peminjaman()->with('barang')->latest('id')->limit(5)->get(),
        ];
    }
}
