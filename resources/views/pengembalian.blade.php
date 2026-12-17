@extends('layout')
@section('title', 'Pengembalian Barang | SIPEMA')
@section('content')
<div class="page-head">
  <div>
    <h1>Pengembalian barang</h1>
    <p class="muted">Barang yang sedang dipinjam. Yang melewati batas kembali tampil paling atas. Stok bertambah sebesar jumlah unit yang kembali dan layak dipinjam lagi.</p>
  </div>
  <span class="badge b-dipinjam big">{{ $dipinjam->total() }} sedang dipinjam</span>
</div>

@forelse($dipinjam as $p)
  @php $bag = $errors->getBag("p{$p->id}"); @endphp
  <article class="trx {{ $p->terlambat ? 'late' : '' }}">
    <div class="trx-head">
      <div>
        <small>#{{ $p->id }} · dipinjam {{ $p->pemohon->name }}</small>
        <h2>{{ $p->barang->nama_barang }} <span class="qty">× {{ $p->jumlah }}</span></h2>
        <small>{{ $p->barang->kode_aset }} · stok tersedia sekarang {{ $p->barang->stok }}</small>
      </div>
      <x-status :status="$p->status" :terlambat="$p->terlambat"/>
    </div>
    <dl class="kv">
      <dt>Diserahkan</dt><dd>{{ \App\Support\Tanggal::waktu($p->diserahkan_pada) }} oleh {{ $p->penyerah?->name ?? '—' }}</dd>
      <dt>Batas kembali</dt>
      <dd class="{{ $p->terlambat ? 'bad-text' : '' }}">{{ \App\Support\Tanggal::tampil($p->tanggal_kembali) }}@if($p->terlambat) · terlambat {{ \Illuminate\Support\Carbon::parse($p->tanggal_kembali)->diffInDays(today()) }} hari @endif</dd>
      @if($p->catatan_serah_terima)<dt>Catatan serah terima</dt><dd>{{ $p->catatan_serah_terima }}</dd>@endif
    </dl>
    @if($bag->any())<div class="error">@foreach($bag->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    <form class="inline-form" method="post" action="{{ route('pengembalian.store', $p) }}" onsubmit="return confirm('Terima pengembalian #{{ $p->id }}? Stok akan bertambah sesuai jumlah yang kembali.')">
      @csrf
      <label class="narrow">Unit kembali & layak pakai (maks. {{ $p->jumlah }})
        <input type="number" name="jumlah_kembali" min="0" max="{{ $p->jumlah }}" value="{{ $bag->any() ? old('jumlah_kembali') : $p->jumlah }}" required>
      </label>
      <label>Catatan <span class="hint">(wajib bila ada unit rusak atau hilang)</span>
        <input name="catatan_pengembalian" maxlength="1000" placeholder="Mis. 1 unit layar retak" value="{{ $bag->any() ? old('catatan_pengembalian') : '' }}">
      </label>
      <button class="ok">✓ Terima pengembalian</button>
    </form>
  </article>
@empty
  <article class="empty-state">🎉 Tidak ada barang yang sedang dipinjam.</article>
@endforelse
{{ $dipinjam->links('pagination::simple-default') }}

@if($selesai->isNotEmpty())
<article class="table-card">
  <h2>Pengembalian terbaru</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Pemohon</th><th>Barang</th><th class="num">Kembali</th><th>Diterima</th><th>Catatan</th></tr></thead>
    <tbody>
    @foreach($selesai as $p)
      <tr><td>{{ $p->id }}</td><td>{{ $p->pemohon->name }}</td><td>{{ $p->barang->nama_barang }}</td>
        <td class="num">{{ $p->jumlah_kembali }} / {{ $p->jumlah }}@if($p->jumlah_kembali < $p->jumlah) <span class="badge b-ditolak">kurang {{ $p->jumlah - $p->jumlah_kembali }}</span>@endif</td>
        <td>{{ \App\Support\Tanggal::waktu($p->dikembalikan_pada) }}<br><small>{{ $p->penerima?->name }}</small></td>
        <td>{{ $p->catatan_pengembalian ?: '—' }}</td></tr>
    @endforeach
    </tbody>
  </table></div>
</article>
@endif
@endsection
