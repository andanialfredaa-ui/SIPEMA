<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
 protected $fillable=['name','email','password','role_id','status_akun']; protected $hidden=['password','remember_token'];
 protected function casts(): array {return ['password'=>'hashed'];}
 public function role(){return $this->belongsTo(Role::class);}
 public function peminjaman(){return $this->hasMany(Peminjaman::class);} }
