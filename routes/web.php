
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