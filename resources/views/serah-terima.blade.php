@extends('layout')
@section('title', 'Serah Terima Barang | SIPEMA')
@section('content')
<div class="page-head">
  <div>
    <h1>Serah terima barang</h1>
    <p class="muted">Pengajuan yang sudah disetujui manager. Serahkan barang fisiknya ke pemohon, lalu catat di sini. Stok tidak berubah di tahap ini karena sudah dipotong saat persetujuan.</p>
  </div>
  <span class="badge b-disetujui big">{{ $menunggu->total() }} menunggu diserahkan</span>
</div>

@forelse($menunggu as $p)
  @php $bag = $errors->getBag("p{$p->id}"); @endphp
  <article class="trx">
    <div class="trx-head">
      <div>
        <small>#{{ $p->id }} · diajukan {{ $p->pemohon->name }}</small>
        <h2>{{ $p->barang->nama_barang }} <span class="qty">× {{ $p->jumlah }}</span></h2>
        <small>{{ $p->barang->kategori->nama_kategori }} · {{ $p->barang->kode_aset }}</small>
      </div>
      <x-status :status="$p->status"/>
    </div>
    <dl class="kv">
      <dt>Ambil di</dt><dd>{{ $p->barang->lokasi_penyimpanan }}</dd>
      <dt>Periode</dt><dd>{{ \App\Support\Tanggal::tampil($p->tanggal_pinjam) }} → {{ \App\Support\Tanggal::tampil($p->tanggal_kembali) }}</dd>
      <dt>Tujuan</dt><dd>{{ $p->tujuan }}</dd>
      <dt>Disetujui oleh</dt><dd>{{ $p->pemeriksa?->name ?? '—' }} · {{ \App\Support\Tanggal::waktu($p->diproses_pada) }}</dd>
    </dl>
    @if($bag->any())<div class="error">@foreach($bag->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    <form class="inline-form" method="post" action="{{ route('serah-terima.store', $p) }}" onsubmit="return confirm('Catat bahwa {{ addslashes($p->barang->nama_barang) }} × {{ $p->jumlah }} sudah diserahkan ke {{ addslashes($p->pemohon->name) }}?')">
      @csrf
      <label>Catatan kelengkapan (opsional)
        <input name="catatan_serah_terima" maxlength="1000" placeholder="Mis. lengkap dengan charger dan tas" value="{{ $bag->any() ? old('catatan_serah_terima') : '' }}">
      </label>
      <button>📦 Catat serah terima</button>
    </form>
  </article>
@empty
  <article class="empty-state">Tidak ada pengajuan yang menunggu diserahkan.</article>
@endforelse
{{ $menunggu->links('pagination::simple-default') }}

@if($terbaru->isNotEmpty())
<article class="table-card">
  <h2>Serah terima terbaru</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Pemohon</th><th>Barang</th><th>Diserahkan</th><th>Oleh</th><th>Status</th></tr></thead>
    <tbody>
    @foreach($terbaru as $p)
      <tr><td>{{ $p->id }}</td><td>{{ $p->pemohon->name }}</td><td>{{ $p->barang->nama_barang }} × {{ $p->jumlah }}</td>
        <td>{{ \App\Support\Tanggal::waktu($p->diserahkan_pada) }}</td><td>{{ $p->penyerah?->name }}</td>
        <td><x-status :status="$p->status" :terlambat="$p->terlambat"/></td></tr>
    @endforeach
    </tbody>
  </table></div>
</article>
@endif
@endsection
