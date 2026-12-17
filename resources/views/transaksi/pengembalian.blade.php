@extends('layout')
@section('title', 'Pengembalian Barang | SIPEMA')
@section('content')
<div class="page-title"><div><h1>Transaksi pengembalian</h1><p>Periksa kondisi tiap barang yang dikembalikan. Baik/rusak kembali ke stok, hilang dikeluarkan dari total aset.</p></div>
  <span class="badge b-dipinjam" style="font-size:14px">{{ $list->count() }} sedang dipinjam</span></div>

@forelse($list as $p)
<div class="card" style="border-left:5px solid {{ $p->terlambat ? '#d62f4b' : 'var(--vio)' }}">
  <div class="row-between" style="margin-bottom:10px">
    <div><h2 style="margin:0"><a href="{{ route('peminjaman.show', $p) }}">{{ $p->kode_peminjaman }}</a> <x-status :status="$p->status" :terlambat="$p->terlambat"/></h2>
      <small>{{ $p->pemohon->name }}{{ $p->pemohon->divisi ? ' · '.$p->pemohon->divisi : '' }} · diserahkan {{ $p->diserahkan_at?->translatedFormat('d M Y') }}</small></div>
    <div class="{{ $p->terlambat ? 'bad-text' : 'muted' }}">⏰ batas kembali {{ $p->tgl_kembali->translatedFormat('d M Y') }}@if($p->terlambat) · terlambat {{ $p->tgl_kembali->diffInDays(today()) }} hari @endif</div>
  </div>
  <form method="POST" action="{{ route('peminjaman.kembali', $p) }}">@csrf
    <input type="hidden" name="dari" value="pengembalian">
    <div class="table-wrap"><table>
      <thead><tr><th>Barang</th><th class="num">Jumlah</th><th style="width:300px">Kondisi saat kembali</th></tr></thead>
      <tbody>@foreach($p->details as $d)
        <tr><td><a href="{{ route('barang.show', $d->barang) }}">{{ $d->barang->nama_barang }}</a> <small>{{ $d->barang->kode_aset }}</small></td><td class="num">{{ $d->jumlah }}</td>
          <td><select name="kondisi[{{ $d->id }}]" required>
            <option value="baik">Baik — kembali ke stok</option><option value="rusak">Rusak — kembali ke stok</option><option value="hilang">Hilang — keluar dari aset</option></select></td></tr>
      @endforeach</tbody>
    </table></div>
    <div class="inline-form" style="margin-top:12px">
      <label>Catatan pengembalian (opsional)<input name="catatan_admin" maxlength="500" placeholder="Mis. kabel charger kurang, sudah dilengkapi"></label>
      <button class="btn-ok" onclick="return confirm('Selesaikan {{ $p->kode_peminjaman }}?')">✓ Terima pengembalian</button>
    </div>
  </form>
</div>
@empty
  <div class="card empty">🎉 Tidak ada barang yang sedang dipinjam.</div>
@endforelse

@if($baruKembali->isNotEmpty())
<div class="card"><h2>Baru dikembalikan</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Kode</th><th>Pemohon</th><th>Barang</th><th>Kondisi</th><th>Waktu</th></tr></thead>
    <tbody>@foreach($baruKembali as $p)
      <tr><td><a href="{{ route('peminjaman.show', $p) }}">{{ $p->kode_peminjaman }}</a></td><td>{{ $p->pemohon->name }}</td>
        <td>{{ $p->details->map(fn ($d) => $d->barang->nama_barang.' ×'.$d->jumlah)->implode(', ') }}</td>
        <td>@foreach($p->details->pluck('kondisi_kembali')->unique() as $k)<span class="badge {{ $k === 'baik' ? 'b-selesai' : 'b-rejected' }}">{{ ucfirst($k) }}</span> @endforeach</td>
        <td>{{ $p->dikembalikan_at?->diffForHumans() }}</td></tr>
    @endforeach</tbody></table></div></div>
@endif
@endsection
