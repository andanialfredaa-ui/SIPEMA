<?php
<<<<<<< HEAD

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password', 'role_id', 'status_akun', 'divisi', 'no_hp', 'last_login_at'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'last_login_at' => 'datetime'];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function peminjaman()
    {
        return $this->hasMany(Peminjaman::class);
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function hasRole(string ...$names): bool
    {
        return in_array($this->role?->nama, $names, true);
    }

    public function isAdmin(): bool { return $this->hasRole('admin'); }
    public function isManager(): bool { return $this->hasRole('manager'); }
    public function isPegawai(): bool { return $this->hasRole('pegawai'); }

    /** Semua akun aktif dengan role tertentu (untuk tujuan notifikasi). */
    public function scopeDenganRole(Builder $q, string $role): Builder
    {
        return $q->where('status_akun', 'aktif')->whereHas('role', fn ($r) => $r->where('nama', $role));
    }
}
=======
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
 protected $fillable=['name','email','password','role_id','status_akun']; protected $hidden=['password','remember_token'];
 protected function casts(): array {return ['password'=>'hashed'];}
 public function role(){return $this->belongsTo(Role::class);}
 public function peminjaman(){return $this->hasMany(Peminjaman::class);} }
>>>>>>> origin/main
