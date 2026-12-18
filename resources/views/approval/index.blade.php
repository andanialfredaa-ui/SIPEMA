@extends('layout')
@section('title', 'Panel Approval | SIPEMA')
@section('content')
<div class="page-title"><div><h1>Panel approval</h1><p>Periksa pengajuan dari pegawai. Penolakan wajib disertai alasan.</p></div>
  <span class="badge b-pending" style="font-size:14px">{{ $pending->count() }} menunggu</span></div>

@forelse($pending as $p)
<div class="card approval-card">
  <div class="row-between" style="margin-bottom:10px">
    <div><h2 style="margin:0"><a href="{{ route('peminjaman.show', $p) }}">{{ $p->kode_peminjaman }}</a></h2>
      <small>Diajukan {{ $p->created_at->diffForHumans() }} oleh <b>{{ $p->pemohon->name }}</b>{{ $p->pemohon->divisi ? ' · '.$p->pemohon->divisi : '' }}</small></div>
    <div class="muted">📅 {{ $p->tgl_pinjam->translatedFormat('d M Y') }} → {{ $p->tgl_kembali->translatedFormat('d M Y') }} ({{ $p->tgl_pinjam->diffInDays($p->tgl_kembali) + 1 }} hari)</div>
  </div>
  <p style="margin:0 0 12px"><b>Keperluan:</b> {{ $p->keperluan }}</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Barang</th><th class="num">Diminta</th><th class="num">Stok sekarang</th></tr></thead>
    <tbody>@foreach($p->details as $d)
      <tr><td><a href="{{ route('barang.show', $d->barang) }}">{{ $d->barang->nama_barang }}</a> <small>{{ $d->barang->kode_aset }}</small></td>
        <td class="num">{{ $d->jumlah }}</td>
        <td class="num">{{ $d->barang->stok }} @if($d->jumlah > $d->barang->stok)<div class="warn-text">⚠ stok kurang saat ini</div>@endif</td></tr>
    @endforeach</tbody>
  </table></div>
  <form method="POST" style="margin-top:14px" class="inline-form">@csrf
    <label>Catatan / alasan <span class="hint" style="display:inline">(wajib bila menolak)</span>
      <input name="catatan_manager" placeholder="Tulis catatan untuk pemohon..." maxlength="500"></label>
    <button class="btn-ok" formaction="{{ route('approval.setujui', $p) }}">✓ Setujui</button>
    <button class="btn-danger" formaction="{{ route('approval.tolak', $p) }}"
      onclick="const f=this.form.catatan_manager; if(!f.value.trim()){f.focus(); f.placeholder='Alasan penolakan wajib diisi'; return false;}">✕ Tolak</button>
  </form>
</div>
@empty
  <div class="card empty">🎉 Tidak ada pengajuan yang menunggu persetujuan.</div>
@endforelse

@if($diproses->isNotEmpty())
<div class="card"><h2>Baru saja saya proses</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Kode</th><th>Pemohon</th><th>Status</th><th>Catatan</th><th>Waktu</th></tr></thead>
    <tbody>@foreach($diproses as $p)
      <tr><td><a href="{{ route('peminjaman.show', $p) }}">{{ $p->kode_peminjaman }}</a></td><td>{{ $p->pemohon->name }}</td>
        <td><x-status :status="$p->status"/></td><td>{{ $p->catatan_manager ?: '—' }}</td><td>{{ $p->approved_at?->diffForHumans() }}</td></tr>
    @endforeach</tbody>
  </table></div>
</div>
@endif
@endsection
