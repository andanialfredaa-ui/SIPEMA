<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';
    protected $fillable = ['peminjaman_id', 'user_id', 'status_lama', 'status_baru', 'catatan'];

    public function user() { return $this->belongsTo(User::class); }
    public function peminjaman() { return $this->belongsTo(Peminjaman::class); }
}
