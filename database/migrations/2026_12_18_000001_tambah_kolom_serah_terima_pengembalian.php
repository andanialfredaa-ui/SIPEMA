<?php
// Anggota 2: kolom untuk Transaksi 3 (serah terima) dan Transaksi 4 (pengembalian).
// Tidak mengubah kolom milik Anggota 1; hanya menambah.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $t) {
            $t->foreignId('diserahkan_oleh')->nullable()->constrained('users');
            $t->timestamp('diserahkan_pada')->nullable();
            $t->text('catatan_serah_terima')->nullable();
            $t->foreignId('diterima_oleh')->nullable()->constrained('users');
            $t->timestamp('dikembalikan_pada')->nullable();
            $t->unsignedInteger('jumlah_kembali')->nullable();
            $t->text('catatan_pengembalian')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $t) {
            $t->dropConstrainedForeignId('diserahkan_oleh');
            $t->dropConstrainedForeignId('diterima_oleh');
            $t->dropColumn(['diserahkan_pada', 'catatan_serah_terima', 'dikembalikan_pada', 'jumlah_kembali', 'catatan_pengembalian']);
        });
    }
};
