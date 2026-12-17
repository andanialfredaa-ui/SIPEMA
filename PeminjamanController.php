<?php
namespace App\Http\Controllers;
use App\Models\{Barang,Peminjaman};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class PeminjamanController extends Controller {
 public function index(Request $r){
 $manager=$r->user()->role->nama==='manager';
 $query=Peminjaman::with(['barang','pemohon','pemeriksa']);
 if(!$manager)$query->where('user_id',$r->user()->id);
 $items=$query->orderByRaw("CASE WHEN status='menunggu' THEN 0 ELSE 1 END")->latest('id')->paginate(12);
 $barang=$manager?[]:Barang::where('stok','>',0)->orderBy('nama_barang')->get();
 return view('peminjaman',compact('items','barang','manager'));
 }
 public function store(Request $r){
 $data=$r->validate(['barang_id'=>'required|integer|exists:barang,id','jumlah'=>'required|integer|min:1|max:2147483647','tanggal_pinjam'=>'required|date_format:Y-m-d|after_or_equal:today','tanggal_kembali'=>'required|date_format:Y-m-d|after_or_equal:tanggal_pinjam','tujuan'=>'required|string|max:1000']);
 DB::transaction(function()use($r,$data){
 $item=Barang::lockForUpdate()->findOrFail($data['barang_id']);
 if($item->stok<$data['jumlah'])throw ValidationException::withMessages(['jumlah'=>'Stok tidak cukup.']);
 $r->user()->peminjaman()->create($data);
 });
 return to_route('peminjaman.index')->with('ok','Pengajuan dikirim.');
 }
 public function putuskan(Request $r,Peminjaman $peminjaman){
 $data=$r->validate(['keputusan'=>'required|in:disetujui,ditolak','alasan_penolakan'=>'required_if:keputusan,ditolak|nullable|string|max:1000']);
 DB::transaction(function()use($r,$data,$peminjaman){
 $pinjam=Peminjaman::lockForUpdate()->findOrFail($peminjaman->id);
 if($pinjam->status!=='menunggu')throw ValidationException::withMessages(['status'=>'Pengajuan sudah diproses.']);
 $setuju=$data['keputusan']==='disetujui';
 if($setuju){
 if($pinjam->tanggal_kembali<today()->toDateString())throw ValidationException::withMessages(['tanggal'=>'Periode peminjaman sudah berakhir.']);
 $changed=Barang::whereKey($pinjam->barang_id)->where('stok','>=',$pinjam->jumlah)->decrement('stok',$pinjam->jumlah);
 if(!$changed)throw ValidationException::withMessages(['stok'=>'Stok tidak cukup untuk persetujuan.']);
 }
 $updated=Peminjaman::whereKey($pinjam->id)->where('status','menunggu')->update([
 'status'=>$data['keputusan'],'diproses_oleh'=>$r->user()->id,'diproses_pada'=>now(),
 'alasan_penolakan'=>$setuju?null:$data['alasan_penolakan']]);
 if(!$updated)throw ValidationException::withMessages(['status'=>'Pengajuan sudah diproses.']);
 },3);
 return back()->with('ok','Pengajuan '.$data['keputusan'].'.');
 }
}
