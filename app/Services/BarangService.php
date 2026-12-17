<?php

namespace App\Services;

use App\Models\{Barang, Kategori, LogAktivitas, StokMutasi, User};
use DomainException;
use Illuminate\Support\Facades\DB;

class BarangService
{
    /** Tambah barang baru + mutasi "barang_baru" + log. */
    public function buat(User $admin, array $data, ?string $fotoPath = null): Barang
    {
        return DB::transaction(function () use ($admin, $data, $fotoPath) {
            $kategoriId = $data['kategori_id'] ?? null;
            if (!empty($data['kategori_baru'])) {
                $kategoriId = Kategori::firstOrCreate(['nama_kategori' => trim($data['kategori_baru'])])->id;
            }

            $barang = Barang::create([
                'kode_aset' => $data['kode_aset'],
                'nama_barang' => $data['nama_barang'],
                'kategori_id' => $kategoriId,
                'stok' => $data['stok'],
                'stok_total' => $data['stok'],
                'kondisi_fisik' => $data['kondisi_fisik'],
                'lokasi_penyimpanan' => $data['lokasi_penyimpanan'],
                'spesifikasi' => ($data['spesifikasi'] ?? null) ?: '-',
                'foto' => $fotoPath,
                'is_active' => true,
                'created_by' => $admin->id,
            ]);

            StokMutasi::create(['barang_id' => $barang->id, 'user_id' => $admin->id, 'jenis' => 'barang_baru',
                'jumlah' => $barang->stok, 'stok_sebelum' => 0, 'stok_sesudah' => $barang->stok, 'keterangan' => 'Barang baru didaftarkan']);
            LogAktivitas::catat($admin, 'tambah_barang', 'barang', "Menambahkan barang {$barang->nama_barang} ({$barang->kode_aset})", $barang->id);

            return $barang;
        });
    }

    /** Penyesuaian stok manual: delta positif = tambah, negatif = kurangi. stok_total ikut berubah. */
    public function sesuaikanStok(Barang $barang, User $admin, int $delta, ?string $keterangan): Barang
    {
        if ($delta === 0) {
            throw new DomainException('Jumlah penyesuaian tidak boleh 0.');
        }

        return DB::transaction(function () use ($barang, $admin, $delta, $keterangan) {
            $barang = Barang::whereKey($barang->id)->lockForUpdate()->firstOrFail();
            if ($delta < 0 && $barang->stok < abs($delta)) {
                throw new DomainException("Stok tersedia hanya {$barang->stok} unit, tidak bisa dikurangi {$this->abs($delta)}.");
            }
            $sebelum = $barang->stok;
            $barang->update(['stok' => $sebelum + $delta, 'stok_total' => $barang->stok_total + $delta]);

            StokMutasi::create(['barang_id' => $barang->id, 'user_id' => $admin->id,
                'jenis' => $delta > 0 ? 'tambah_stok' : 'kurang_stok', 'jumlah' => abs($delta),
                'stok_sebelum' => $sebelum, 'stok_sesudah' => $sebelum + $delta, 'keterangan' => $keterangan]);
            LogAktivitas::catat($admin, $delta > 0 ? 'tambah_stok' : 'kurang_stok', 'barang',
                ($delta > 0 ? 'Menambah' : 'Mengurangi')." stok {$barang->nama_barang} sebanyak {$this->abs($delta)} unit", $barang->id);

            return $barang;
        });
    }

    private function abs(int $n): int { return abs($n); }
}
