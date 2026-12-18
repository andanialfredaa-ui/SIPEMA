@extends('layout')
@section('content')
<h1>{{ $manager?'Persetujuan peminjaman':'Peminjaman saya' }}</h1>
@unless($manager)
<article><h2>Ajukan peminjaman</h2>
<form class="entry" method="post" action="{{ route('peminjaman.store') }}">
@csrf
<label>Barang<select name="barang_id" required><option value="">Pilih barang</option>
@foreach($barang as $b)
<option value="{{ $b->id }}" @selected(old('barang_id')==$b->id)>{{ $b->nama_barang }} · {{ $b->kode_aset }} ({{ $b->stok }} tersedia)</option>
@endforeach
</select></label>
<label>Jumlah<input type="number" min="1" name="jumlah" value="{{ old('jumlah',1) }}" required></label>
<label>Tanggal pinjam<input type="date" min="{{ today()->toDateString() }}" name="tanggal_pinjam" value="{{ old('tanggal_pinjam') }}" required></label>
<label>Rencana kembali<input type="date" name="tanggal_kembali" value="{{ old('tanggal_kembali') }}" required></label>
<label>Tujuan<textarea name="tujuan" required maxlength="1000">{{ old('tujuan') }}</textarea></label>
<button>Kirim pengajuan</button></form></article>
@endunless
<h2>Riwayat dan status</h2>
@forelse($items as $p)
<article><small>#{{ $p->id }} · {{ strtoupper($p->status) }} · {{ $p->pemohon->name }}</small>
<h3>{{ $p->barang->nama_barang }} × {{ $p->jumlah }}</h3>
<p>{{ $p->tanggal_pinjam }} – {{ $p->tanggal_kembali }} · {{ $p->tujuan }}</p>
@if($p->diproses_pada)
<p>{{ $p->pemeriksa?->name }} · {{ $p->diproses_pada }} WIB</p>
<p>{{ $p->alasan_penolakan }}</p>
@endif
@if($manager && $p->status==='menunggu')
<p>Stok tersedia {{ $p->barang->stok }}</p>
<form class="entry" method="post" action="{{ route('peminjaman.putuskan',$p) }}">
@csrf @method('PATCH')
<button name="keputusan" value="disetujui">Setujui</button>
<label>Alasan jika ditolak<input name="alasan_penolakan" maxlength="1000"></label>
<button class="danger" name="keputusan" value="ditolak">Tolak</button></form>
@endif
</article>
@empty <p>Belum ada pengajuan.</p> @endforelse
{{ $items->links('pagination::simple-default') }}
@endsection
