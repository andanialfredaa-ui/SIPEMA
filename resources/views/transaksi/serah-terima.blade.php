@extends('layout')
@section('title', 'Serah Terima Barang | SIPEMA')
@section('content')
<div class="page-title"><div><h1>Transaksi serah terima</h1><p>Pengajuan yang sudah disetujui manager. Serahkan barang fisiknya, lalu catat di sini — stok akan berkurang otomatis.</p></div>
  <span class="badge b-approved" style="font-size:14px">{{ $list->count() }} siap diserahkan</span></div>

@forelse($list as $p)
<div class="card" style="border-left:5px solid var(--blue)">
  <div class="row-between" style="margin-bottom:10px">
    <div><h2 style="margin:0"><a href="{{ route('peminjaman.show', $p) }}">{{ $p->kode_peminjaman }}</a></h2>
      <small>{{ $p->pemohon->name }}{{ $p->pemohon->divisi ? ' · '.$p->pemohon->divisi : '' }} · disetujui {{ $p->manager?->name }} {{ $p->approved_at?->diffForHumans() }}</small></div>
    <div class="muted">📅 ambil {{ $p->tgl_pinjam->translatedFormat('d M Y') }} · kembali {{ $p->tgl_kembali->translatedFormat('d M Y') }}</div>
  </div>
  @php $kurang = $p->details->contains(fn ($d) => $d->jumlah > $d->barang->stok); @endphp
  <div class="table-wrap"><table>
    <thead><tr><th>Barang</th><th>Lokasi</th><th class="num">Diserahkan</th><th class="num">Stok gudang</th></tr></thead>
    <tbody>@foreach($p->details as $d)
      <tr><td><a href="{{ route('barang.show', $d->barang) }}">{{ $d->barang->nama_barang }}</a> <small>{{ $d->barang->kode_aset }}</small></td>
        <td>📍 {{ $d->barang->lokasi_penyimpanan }}</td><td class="num">{{ $d->jumlah }}</td>
        <td class="num">{{ $d->barang->stok }} @if($d->jumlah > $d->barang->stok)<div class="warn-text">⚠ kurang</div>@endif</td></tr>
    @endforeach</tbody>
  </table></div>
  <div class="actions" style="margin-top:14px">
    <form method="POST" action="{{ route('peminjaman.serahkan', $p) }}" onsubmit="return confirm('Catat {{ $p->kode_peminjaman }} sudah diserahkan ke {{ addslashes($p->pemohon->name) }}?')">@csrf
      <input type="hidden" name="dari" value="serah-terima"><button @disabled($kurang)>📦 Catat penyerahan</button></form>
    <a class="button btn-ghost" href="{{ route('peminjaman.show', $p) }}">Lihat detail</a>
    @if($kurang)<span class="warn-text">Stok tidak cukup — tambah stok dulu di halaman barang.</span>@endif
  </div>
</div>
@empty
  <div class="card empty">Tidak ada barang yang menunggu diserahkan.</div>
@endforelse

@if($selesaiHariIni->isNotEmpty())
<div class="card"><h2>Diserahkan hari ini</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Kode</th><th>Pemohon</th><th>Barang</th><th>Jam</th></tr></thead>
    <tbody>@foreach($selesaiHariIni as $p)
      <tr><td><a href="{{ route('peminjaman.show', $p) }}">{{ $p->kode_peminjaman }}</a></td><td>{{ $p->pemohon->name }}</td>
        <td>{{ $p->details->map(fn ($d) => $d->barang->nama_barang.' ×'.$d->jumlah)->implode(', ') }}</td><td>{{ $p->diserahkan_at->format('H:i') }}</td></tr>
    @endforeach</tbody></table></div></div>
@endif
@endsection
