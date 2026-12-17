<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\LaporanPeminjamanController;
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
use App\Http\Controllers\LokasiPenyimpananController;

Route::middleware(['auth', CheckRole::class.':admin'])->group(function () {
    Route::resource('lokasi-penyimpanan', LokasiPenyimpananController::class);
});
use App\Http\Controllers\LaporanKerusakanController;

Route::middleware('auth')->group(function () {

    // Pegawai membuat laporan kerusakan
    Route::middleware(CheckRole::class.':pegawai')->group(function () {
        Route::get('/laporan-kerusakan/create', [LaporanKerusakanController::class, 'create'])
            ->name('laporan-kerusakan.create');

        Route::post('/laporan-kerusakan', [LaporanKerusakanController::class, 'store'])
            ->name('laporan-kerusakan.store');
    });

    // Admin dan manager melihat laporan
    Route::middleware(CheckRole::class.':admin,manager,pegawai')->group(function () {
    Route::get('/laporan-kerusakan', [LaporanKerusakanController::class, 'index'])
        ->name('laporan-kerusakan.index');
});

    // Admin memperbarui status laporan
    Route::middleware(CheckRole::class.':admin')->group(function () {
        Route::patch('/laporan-kerusakan/{laporanKerusakan}', [LaporanKerusakanController::class, 'update'])
            ->name('laporan-kerusakan.update');
    });

});
// Laporan peminjaman untuk Admin dan Manager
Route::middleware(['auth', CheckRole::class.':admin,manager'])->group(function () {
    Route::get('/laporan-peminjaman', [LaporanPeminjamanController::class, 'index'])
        ->name('laporan-peminjaman.index');
});