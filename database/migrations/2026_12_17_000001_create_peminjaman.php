<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::create('peminjaman',function(Blueprint $t){
 $t->id();
 $t->foreignId('user_id')->constrained('users');
 $t->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
 $t->unsignedInteger('jumlah');
 $t->date('tanggal_pinjam');
 $t->date('tanggal_kembali');
 $t->text('tujuan');
 $t->string('status')->default('menunggu')->index();
 $t->foreignId('diproses_oleh')->nullable()->constrained('users');
 $t->timestamp('diproses_pada')->nullable();
 $t->text('alasan_penolakan')->nullable();
 $t->timestamps();
 });
 }
 public function down():void {Schema::dropIfExists('peminjaman');}
};
