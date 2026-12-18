<?php
// Rute bagian Anggota 2: Kategori (Master 2), Serah Terima (Transaksi 3), Pengembalian (Transaksi 4).
// Dimuat dari routes/web.php lewat satu baris require. Gaya middleware sama dengan Anggota 1.
use App\Http\Controllers\{KategoriController, PengembalianController, SerahTerimaController};
use App\Http\Middleware\CheckRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', CheckRole::class.':admin'])->group(function () {
    Route::resource('kategori', KategoriController::class)->except('show');

    Route::get('/serah-terima', [SerahTerimaController::class, 'index'])->name('serah-terima.index');
    Route::post('/serah-terima/{peminjaman}', [SerahTerimaController::class, 'store'])->name('serah-terima.store');

    Route::get('/pengembalian', [PengembalianController::class, 'index'])->name('pengembalian.index');
    Route::post('/pengembalian/{peminjaman}', [PengembalianController::class, 'store'])->name('pengembalian.store');
});
