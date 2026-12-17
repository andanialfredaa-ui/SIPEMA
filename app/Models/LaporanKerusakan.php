<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanKerusakan extends Model
{
    protected $table = 'laporan_kerusakan';

    protected $fillable = [
        'barang_id',
        'user_id',
        'judul_laporan',
        'deskripsi_kerusakan',
        'tanggal_kerusakan',
        'foto',
        'status',
        'catatan_admin',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}