<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Peminjaman extends Model {
 protected $table='peminjaman';
 protected $fillable=['barang_id','jumlah','tanggal_pinjam','tanggal_kembali','tujuan'];
 public function pemohon(){return $this->belongsTo(User::class,'user_id');}
 public function barang(){return $this->belongsTo(Barang::class);}
 public function pemeriksa(){return $this->belongsTo(User::class,'diproses_oleh');}
}
