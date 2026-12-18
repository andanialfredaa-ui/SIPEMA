<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PortalController;
Route::get('/', [PortalController::class,'catalog'])->name('home');
Route::middleware('guest')->group(function(){
 Route::view('/login','login')->name('login');
 Route::post('/login',[PortalController::class,'login'])->middleware('throttle:10,1');
 Route::view('/register','register')->name('register');
 Route::post('/register',[PortalController::class,'register']);
});
Route::middleware('auth')->group(function(){
 Route::post('/logout',[PortalController::class,'logout'])->name('logout');
 Route::get('/dashboard',[PortalController::class,'dashboard'])->middleware(\App\Http\Middleware\CheckRole::class.':admin,manager,pegawai')->name('dashboard');
 Route::get('/admin', [PortalController::class,'dashboard'])->middleware(\App\Http\Middleware\CheckRole::class.':admin');
});

use App\Http\Controllers\{BarangController,PeminjamanController};
use App\Http\Middleware\CheckRole;
Route::middleware('auth')->group(function(){
 Route::middleware(CheckRole::class.':admin')->group(function(){
 Route::resource('barang',BarangController::class)->parameters(['barang'=>'barang']);
 });
 Route::get('/peminjaman',[PeminjamanController::class,'index'])->middleware(CheckRole::class.':pegawai,manager')->name('peminjaman.index');
 Route::post('/peminjaman',[PeminjamanController::class,'store'])->middleware(CheckRole::class.':pegawai')->name('peminjaman.store');
 Route::patch('/peminjaman/{peminjaman}',[PeminjamanController::class,'putuskan'])->middleware(CheckRole::class.':manager')->name('peminjaman.putuskan');
});
<<<<<<< HEAD

// Anggota 2: kategori, serah terima, pengembalian
require __DIR__.'/anggota2.php';
=======
>>>>>>> origin/main
