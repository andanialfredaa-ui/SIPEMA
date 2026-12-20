<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::table('peminjaman',function(Blueprint $t){
 $t->foreignId('barang_id')->nullable()->constrained('barang')->restrictOnDelete();
 $t->unsignedInteger('jumlah')->nullable();
 $t->date('tanggal_pinjam')->nullable();
 $t->date('tanggal_kembali')->nullable();
 $t->text('tujuan')->nullable();
 $t->foreignId('diproses_oleh')->nullable()->constrained('users');
 $t->timestamp('diproses_pada')->nullable();
 $t->text('alasan_penolakan')->nullable();
 });
 }
 public function down():void {
     Schema::table('peminjaman', function (Blueprint $t) {
         $t->dropConstrainedForeignId('barang_id');
         $t->dropConstrainedForeignId('diproses_oleh');
         $t->dropColumn(['jumlah', 'tanggal_pinjam', 'tanggal_kembali', 'tujuan', 'diproses_pada', 'alasan_penolakan']);
     });
 }
};
