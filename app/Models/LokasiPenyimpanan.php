<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LokasiPenyimpanan extends Model
{
    protected $table = 'lokasi_penyimpanan';

    protected $fillable = [
        'kode_lokasi',
        'nama_lokasi',
        'gedung',
        'ruangan',
        'deskripsi',
    ];
}