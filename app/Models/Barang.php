<?php
<<<<<<< HEAD

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Barang extends Model
{
    protected $table = 'barang';
    protected $fillable = ['kode_aset', 'nama_barang', 'kategori_id', 'stok', 'stok_total', 'kondisi_fisik',
        'lokasi_penyimpanan', 'spesifikasi', 'foto', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function kategori() { return $this->belongsTo(Kategori::class); }
    public function pembuat() { return $this->belongsTo(User::class, 'created_by'); }
    public function detailPeminjaman() { return $this->hasMany(PeminjamanDetail::class); }
    public function mutasi() { return $this->hasMany(StokMutasi::class)->latest('id'); }

    public function scopeAktif(Builder $q): Builder { return $q->where('is_active', true); }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? Storage::disk('public')->url($this->foto) : null;
    }

    /** Unit yang sedang tidak ada di gudang (dipinjam / belum kembali). */
    public function getSedangKeluarAttribute(): int
    {
        return max(0, $this->stok_total - $this->stok);
    }
}
=======
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Barang extends Model {protected $table='barang'; protected $fillable=['kode_aset','nama_barang','kategori_id','stok','kondisi_fisik','lokasi_penyimpanan','spesifikasi']; public function kategori(){return $this->belongsTo(Kategori::class);} public function peminjaman(){return $this->hasMany(Peminjaman::class);} }

>>>>>>> origin/main
