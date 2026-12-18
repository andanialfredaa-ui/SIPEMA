<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{Barang,User,Peminjaman};
use Illuminate\Foundation\Testing\RefreshDatabase;
class AnggotaSatuTest extends TestCase {
 use RefreshDatabase;
 protected function setUp():void{parent::setUp();$this->seed();}
 private function asRole($role){return $this->actingAs(User::whereHas('role',fn($q)=>$q->where('nama',$role))->firstOrFail());}
 private function ajukan($n=2){
 return $this->asRole('pegawai')->post('/peminjaman',['barang_id'=>1,'jumlah'=>$n,'tanggal_pinjam'=>today()->toDateString(),'tanggal_kembali'=>today()->addDay()->toDateString(),'tujuan'=>'Rapat']);
 }
 public function test_akses():void{
 $this->get('/')->assertOk();
 $this->get('/barang')->assertRedirect('/login');
 $this->post('/peminjaman')->assertRedirect('/login');
 $this->asRole('manager')->post('/peminjaman')->assertForbidden();
 $this->asRole('admin')->get('/peminjaman')->assertForbidden();
 $this->asRole('pegawai')->get('/barang')->assertForbidden();
 $this->get('/peminjaman')->assertOk();
 $this->get('/dashboard')->assertOk();
 auth()->user()->update(['status_akun'=>'nonaktif']);
 $this->get('/dashboard')->assertForbidden();
 }
 public function test_barang():void{
 $this->asRole('admin')->get('/barang')->assertOk();
 $this->get('/barang/create')->assertOk();
 $d=Barang::first()->only(['kode_aset','nama_barang','kategori_id','stok','kondisi_fisik','lokasi_penyimpanan','spesifikasi']);
 $this->post('/barang',$d)->assertSessionHasErrors('kode_aset');
 $d['kode_aset']='UJI';
 $this->post('/barang',$d)->assertRedirect('/barang');
 $id=Barang::where('kode_aset','UJI')->firstOrFail()->id;
 $this->get("/barang/$id")->assertOk();
 $this->get("/barang/$id/edit")->assertOk();
 $d['stok_awal']=$d['stok'];
 $d['stok']=7;
 $this->put("/barang/$id",$d)->assertRedirect('/barang');
 $this->assertEquals(7,Barang::find($id)->stok);
 $this->delete("/barang/$id")->assertRedirect('/barang');
 $this->assertDatabaseMissing('barang',['id'=>$id]);
 }
 public function test_setuju():void{
 $this->ajukan(99)->assertSessionHasErrors('jumlah');
 $this->ajukan()->assertRedirect('/peminjaman');
 $this->ajukan(15);
 $yes=['keputusan'=>'disetujui'];
 $this->patch('/peminjaman/1',$yes)->assertForbidden();
 $this->asRole('manager')->get('/peminjaman')->assertOk();
 $this->patch('/peminjaman/1',$yes);
 $this->assertEquals(13,Barang::first()->stok);
 $this->patch('/peminjaman/1',$yes)->assertSessionHasErrors('status');
 $this->patch('/peminjaman/2',$yes)->assertSessionHasErrors('stok');
 $this->assertEquals(13,Barang::first()->stok);
 $this->asRole('admin')->delete('/barang/1')->assertSessionHasErrors('barang');
 }
 public function test_tolak():void{
 $this->ajukan();
 $no=['keputusan'=>'ditolak'];
 $this->asRole('manager')->patch('/peminjaman/1',$no)->assertSessionHasErrors('alasan_penolakan');
 $this->patch('/peminjaman/1',$no+['alasan_penolakan'=>'Servis']);
 $this->assertDatabaseHas('peminjaman',['status'=>'ditolak','alasan_penolakan'=>'Servis','diproses_oleh'=>auth()->id()]);
 $this->assertEquals(15,Barang::first()->stok);
 }
}
