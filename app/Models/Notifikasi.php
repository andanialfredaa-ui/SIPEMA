<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $fillable = ['user_id', 'peminjaman_id', 'judul', 'pesan', 'tipe', 'is_read'];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    /** tipe => [label, ikon] */
    public const TIPE = [
        'pengajuan_baru' => ['Pengajuan baru', '📥'],
        'disetujui' => ['Disetujui', '✅'],
        'ditolak' => ['Ditolak', '⛔'],
        'siap_diambil' => ['Siap diserahkan', '📦'],
        'diserahkan' => ['Barang diserahkan', '🤝'],
        'jatuh_tempo' => ['Jatuh tempo', '⏰'],
        'terlambat' => ['Terlambat', '🚨'],
        'selesai' => ['Selesai', '🏁'],
        'dibatalkan' => ['Dibatalkan', '↩️'],
        'stok_menipis' => ['Stok menipis', '📉'],
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function peminjaman() { return $this->belongsTo(Peminjaman::class); }

    /**
     * Kirim satu notifikasi ke satu user atau banyak user.
     *
     * @param User|iterable<User> $penerima
     */
    public static function kirim($penerima, string $tipe, string $judul, string $pesan, ?int $peminjamanId = null): void
    {
        $daftar = $penerima instanceof User ? [$penerima] : $penerima;
        foreach ($daftar as $user) {
            static::create([
                'user_id' => $user->id, 'peminjaman_id' => $peminjamanId,
                'judul' => $judul, 'pesan' => $pesan, 'tipe' => $tipe,
            ]);
        }
    }

    public function getIkonAttribute(): string { return self::TIPE[$this->tipe][1] ?? '🔔'; }
    public function getTipeLabelAttribute(): string { return self::TIPE[$this->tipe][0] ?? $this->tipe; }
}
