<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Peminjaman extends Model {
 protected $table='peminjaman';
 protected $fillable=['barang_id','jumlah','tanggal_pinjam','tanggal_kembali','tujuan'];
 public function pemohon(){return $this->belongsTo(User::class,'user_id');}
 public function barang(){return $this->belongsTo(Barang::class);}
 public function pemeriksa(){return $this->belongsTo(User::class,'diproses_oleh');}
<<<<<<< HEAD
 // --- Anggota 2: serah terima & pengembalian ---
 public function penyerah(){return $this->belongsTo(User::class,'diserahkan_oleh');}
 public function penerima(){return $this->belongsTo(User::class,'diterima_oleh');}
 public function getTerlambatAttribute():bool{return $this->status==='dipinjam' && \Illuminate\Support\Carbon::parse($this->tanggal_kembali)->lt(today());}
=======
>>>>>>> origin/main
}
