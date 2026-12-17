<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';
    protected $fillable = ['user_id', 'aksi', 'modul', 'referensi_id', 'deskripsi', 'ip_address'];

    public const MODUL = ['auth' => 'Akun', 'barang' => 'Barang', 'peminjaman' => 'Peminjaman'];

    public function user() { return $this->belongsTo(User::class); }

    public static function catat(?User $user, string $aksi, string $modul, string $deskripsi, ?int $referensiId = null): self
    {
        return static::create([
            'user_id' => $user?->id, 'aksi' => $aksi, 'modul' => $modul, 'referensi_id' => $referensiId,
            'deskripsi' => $deskripsi, 'ip_address' => request()?->ip(),
        ]);
    }
}
