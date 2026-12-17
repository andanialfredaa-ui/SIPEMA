<?php
namespace App\Http\Controllers;
use App\Models\{Barang,Kategori};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
class BarangController extends Controller {
 public function index(){return view('barang', ['items'=>Barang::with('kategori')->latest('id')->paginate(15)]);}
 public function show(Barang $barang){return view('detail',compact('barang'));}
 public function create(){return $this->edit(new Barang);}
 public function edit(Barang $barang){return view('form-barang',['barang'=>$barang,'kategori'=>Kategori::orderBy('nama_kategori')->get()]);}
 private function data(Request $r,Barang $barang):array {
 return $r->validate([
 'kode_aset'=>['required','string','max:255',Rule::unique('barang')->ignore($barang)],
 'nama_barang'=>'required|string|max:255','kategori_id'=>'required|integer|exists:kategori,id',
 'stok'=>'required|integer|min:0|max:2147483647','kondisi_fisik'=>'required|string|max:255',
 'lokasi_penyimpanan'=>'required|string|max:255','spesifikasi'=>'required|string|max:5000']);
 }
 public function store(Request $r){
 Barang::create($this->data($r,new Barang));
 return to_route('barang.index')->with('ok','Barang ditambahkan.');
 }
 public function update(Request $r,Barang $barang){
 $data=$this->data($r,$barang);
 $r->validate(['stok_awal'=>'required|integer']);
 $updated=DB::transaction(function()use($r,$barang,$data){
 $item=Barang::lockForUpdate()->findOrFail($barang->id);
 if((int)$item->stok!==$r->integer('stok_awal'))return false;
 return $item->update($data);
 });
 if(!$updated)return to_route('barang.edit',$barang)->withErrors(['stok'=>'Stok berubah. Periksa data terbaru sebelum menyimpan.']);
 return to_route('barang.index')->with('ok','Barang diperbarui.');
 }
 public function destroy(Barang $barang){
 return DB::transaction(function()use($barang){
 $item=Barang::lockForUpdate()->findOrFail($barang->id);
 if($item->peminjaman()->exists())return back()->withErrors(['barang'=>'Barang dengan riwayat peminjaman tidak bisa dihapus.']);
 $item->delete();
 return to_route('barang.index')->with('ok','Barang dihapus.');
 });
 }
}
