<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Perluasan tabel yang sudah ada ----
        Schema::table('users', function (Blueprint $t) {
            $t->string('divisi', 100)->nullable();
            $t->string('no_hp', 20)->nullable();
            $t->timestamp('last_login_at')->nullable();
        });

        // `stok` tetap berarti "stok tersedia untuk dipinjam"; `stok_total` = seluruh unit milik kantor.
        Schema::table('barang', function (Blueprint $t) {
            $t->unsignedInteger('stok_total')->default(0);
            $t->string('foto')->nullable();
            $t->boolean('is_active')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });
        DB::table('barang')->update(['stok_total' => DB::raw('stok')]);

        // ---- Tabel baru ----
        Schema::create('peminjaman', function (Blueprint $t) {
            $t->id();
            $t->string('kode_peminjaman')->unique();
            $t->foreignId('user_id')->constrained('users');
            $t->text('keperluan');
            $t->date('tgl_pinjam');
            $t->date('tgl_kembali');
            $t->string('status')->default('pending')->index(); // pending|approved|rejected|dipinjam|selesai|dibatalkan
            $t->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('catatan_manager')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('diserahkan_at')->nullable();
            $t->timestamp('dikembalikan_at')->nullable();
            $t->text('catatan_admin')->nullable();
            $t->timestamps();
        });

        Schema::create('peminjaman_detail', function (Blueprint $t) {
            $t->id();
            $t->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
            $t->foreignId('barang_id')->constrained('barang');
            $t->unsignedInteger('jumlah');
            $t->string('kondisi_kembali')->nullable(); // baik|rusak|hilang
            $t->timestamps();
            $t->unique(['peminjaman_id', 'barang_id']);
        });

        Schema::create('stok_mutasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('peminjaman_id')->nullable()->constrained('peminjaman')->nullOnDelete();
            $t->string('jenis'); // barang_baru|tambah_stok|kurang_stok|dipinjam|dikembalikan|hilang
            $t->unsignedInteger('jumlah');
            $t->unsignedInteger('stok_sebelum');
            $t->unsignedInteger('stok_sesudah');
            $t->string('keterangan')->nullable();
            $t->timestamps();
        });

        Schema::create('riwayat_status', function (Blueprint $t) {
            $t->id();
            $t->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status_lama')->nullable();
            $t->string('status_baru');
            $t->string('catatan')->nullable();
            $t->timestamps();
        });

        Schema::create('notifikasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('peminjaman_id')->nullable()->constrained('peminjaman')->cascadeOnDelete();
            $t->string('judul', 100);
            $t->string('pesan');
            $t->string('tipe', 30);
            $t->boolean('is_read')->default(false);
            $t->timestamps();
            $t->index(['user_id', 'is_read']);
        });

        Schema::create('log_aktivitas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('aksi', 50);
            $t->string('modul', 20); // auth|barang|peminjaman
            $t->unsignedBigInteger('referensi_id')->nullable();
            $t->string('deskripsi');
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
            $t->index(['modul', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('riwayat_status');
        Schema::dropIfExists('stok_mutasi');
        Schema::dropIfExists('peminjaman_detail');
        Schema::dropIfExists('peminjaman');
        Schema::table('barang', function (Blueprint $t) {
            $t->dropConstrainedForeignId('created_by');
            $t->dropColumn(['stok_total', 'foto', 'is_active']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['divisi', 'no_hp', 'last_login_at']);
        });
    }
};
