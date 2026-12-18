<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMutasi extends Model
{
    protected $table = 'stok_mutasi';
    protected $fillable = ['barang_id', 'user_id', 'peminjaman_id', 'jenis', 'jumlah', 'stok_sebelum', 'stok_sesudah', 'keterangan'];

    public const JENIS = [
        'barang_baru' => 'Barang baru',
        'tambah_stok' => 'Tambah stok',
        'kurang_stok' => 'Kurang stok',
        'dipinjam' => 'Dipinjam',
        'dikembalikan' => 'Dikembalikan',
        'hilang' => 'Hilang (dihapus dari aset)',
    ];

    public function barang() { return $this->belongsTo(Barang::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function peminjaman() { return $this->belongsTo(Peminjaman::class); }
}
