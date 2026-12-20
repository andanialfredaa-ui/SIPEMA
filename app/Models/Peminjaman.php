<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Peminjaman extends Model {
 protected $table='peminjaman';

    public const STATUS = [
        'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak',
        'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak',
        'dipinjam' => 'Dipinjam', 'selesai' => 'Selesai', 'dikembalikan' => 'Dikembalikan',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $fillable = [
        'barang_id', 'jumlah', 'tanggal_pinjam', 'tanggal_kembali', 'tujuan',
        'kode_peminjaman', 'user_id', 'keperluan', 'tgl_pinjam', 'tgl_kembali',
        'status', 'manager_id', 'catatan_manager', 'approved_at', 'admin_id',
        'diserahkan_at', 'dikembalikan_at', 'catatan_admin',
    ];
    protected $casts = [
        'tgl_pinjam' => 'date', 'tgl_kembali' => 'date', 'approved_at' => 'datetime',
        'diserahkan_at' => 'datetime', 'dikembalikan_at' => 'datetime',
    ];

    public function details() { return $this->hasMany(PeminjamanDetail::class); }
    public function manager() { return $this->belongsTo(User::class, 'manager_id'); }
    public function admin() { return $this->belongsTo(User::class, 'admin_id'); }
    public function riwayat() { return $this->hasMany(RiwayatStatus::class); }

 public function pemohon(){return $this->belongsTo(User::class,'user_id');}
 public function barang(){return $this->belongsTo(Barang::class);}
    // Kartu dashboard lama membaca satu nama barang, termasuk untuk pinjaman multi-item.
    public function getBarangAttribute()
    {
        if ($this->barang_id !== null) {
            return $this->getRelationValue('barang');
        }
        $this->loadMissing('details.barang');
        $nama = $this->details->map(fn ($detail) => $detail->barang?->nama_barang)
            ->filter()->implode(', ');
        return new Barang(['nama_barang' => $nama ?: 'Barang tidak tersedia']);
    }

    public function getJumlahAttribute($value)
    {
        return $value ?? $this->details->sum('jumlah');
    }

    public function getTanggalPinjamAttribute($value)
    {
        return $value ?? $this->tgl_pinjam?->toDateString();
    }

    public function getTanggalKembaliAttribute($value)
    {
        return $value ?? $this->tgl_kembali?->toDateString();
    }

    public function getStatusLabelAttribute()
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function pemeriksa(){return $this->belongsTo(User::class,'diproses_oleh');}
 // --- Anggota 2: serah terima & pengembalian ---
 public function penyerah(){return $this->belongsTo(User::class,'diserahkan_oleh');}
 public function penerima(){return $this->belongsTo(User::class,'diterima_oleh');}
 public function getTerlambatAttribute():bool{return $this->status==='dipinjam' && \Illuminate\Support\Carbon::parse($this->tanggal_kembali ?? $this->tgl_kembali)->lt(today());}
}
