<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\{ApprovalController, LaporanPeminjamanController, TransaksiController};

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
use App\Http\Controllers\{AktivitasController, NotifikasiController};
use App\Models\Peminjaman;

// Form pengembalian Anggota 2 hanya memproses pengajuan satu barang.
Route::bind('peminjaman', function ($id, $route) {
    $query = Peminjaman::query();
    if ($route->named('pengembalian.store')) {
        $query->whereNotNull('barang_id');
    }
    return $query->findOrFail($id);
});

Route::middleware(['auth', CheckRole::class.':admin,manager,pegawai'])->group(function () {
    Route::get('/aktivitas', [AktivitasController::class, 'index'])->name('aktivitas.index');
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{notifikasi}/buka', [NotifikasiController::class, 'buka'])->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::get('/barang/{barang}', [BarangController::class, 'show'])->whereNumber('barang')->name('barang.show');
});
Route::middleware('auth')->group(function(){
 Route::middleware(CheckRole::class.':admin')->group(function(){
 Route::resource('barang',BarangController::class)->except('show')->parameters(['barang'=>'barang']);
 });
 Route::middleware(CheckRole::class.':pegawai')->group(function () {
     Route::get('/peminjaman/create', [PeminjamanController::class, 'create'])->name('peminjaman.create');
     Route::post('/peminjaman/{peminjaman}/batal', [PeminjamanController::class, 'batal'])->name('peminjaman.batal');
 });
 Route::middleware(CheckRole::class.':manager')->group(function () {
     Route::get('/approval', [ApprovalController::class, 'index'])->name('approval.index');
     Route::post('/peminjaman/{peminjaman}/setujui', [ApprovalController::class, 'setujui'])->name('approval.setujui');
     Route::post('/peminjaman/{peminjaman}/tolak', [ApprovalController::class, 'tolak'])->name('approval.tolak');
 });
 Route::middleware(CheckRole::class.':admin')->group(function () {
     Route::prefix('admin')->name('admin.')->group(function () {
         Route::resource('barang', BarangController::class)->except('show');
         Route::post('/barang/{barang}/stok', [BarangController::class, 'stok'])->name('barang.stok');
     });
     Route::post('/peminjaman/{peminjaman}/serahkan', [PeminjamanController::class, 'serahkan'])->name('peminjaman.serahkan');
     Route::post('/peminjaman/{peminjaman}/kembali', [PeminjamanController::class, 'kembali'])->name('peminjaman.kembali');
     Route::get('/transaksi/serah-terima', [TransaksiController::class, 'serahTerima'])->name('transaksi.serah-terima');
     Route::get('/transaksi/pengembalian', [TransaksiController::class, 'pengembalian'])->name('transaksi.pengembalian');
 });
 Route::get('/peminjaman/{peminjaman}', [PeminjamanController::class, 'show'])
     ->middleware(CheckRole::class.':pegawai,manager,admin')->name('peminjaman.show');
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

// Anggota 2: kategori, serah terima, pengembalian
require __DIR__.'/anggota2.php';
