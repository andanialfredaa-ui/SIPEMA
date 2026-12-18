@extends('layout')
@section('title', 'Peminjaman | SIPEMA')
@section('content')
@php $u = auth()->user(); @endphp
<div class="page-title"><div><h1>{{ $u->isPegawai() ? 'Peminjaman saya' : 'Semua peminjaman' }}</h1><p>Klik kode peminjaman untuk melihat detail dan tracking.</p></div>
  @if($u->isPegawai())<a class="button" href="{{ route('peminjaman.create') }}">+ Ajukan peminjaman</a>@endif</div>

<form class="toolbar" method="GET">
  @unless($u->isPegawai())<input name="q" placeholder="Cari kode atau nama pemohon..." value="{{ request('q') }}">@endunless
  <select name="status"><option value="">Semua status</option>
    @foreach($statuses as $k => $label)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>@endforeach</select>
  <button>Terapkan</button>
</form>

<div class="card"><div class="table-wrap"><table>
  <thead><tr><th>Kode</th>@unless($u->isPegawai())<th>Pemohon</th>@endunless<th>Barang</th><th>Periode</th><th>Status</th></tr></thead>
  <tbody>
  @forelse($list as $p)
    <tr><td><a href="{{ route('peminjaman.show', $p) }}"><b>{{ $p->kode_peminjaman }}</b></a><br><small>{{ $p->created_at->translatedFormat('d M Y') }}</small></td>
      @unless($u->isPegawai())<td>{{ $p->pemohon->name }}</td>@endunless
      <td>{{ $p->details->map(fn($d) => $d->barang->nama_barang.' ×'.$d->jumlah)->implode(', ') }}</td>
      <td>{{ $p->tgl_pinjam->translatedFormat('d M') }} → {{ $p->tgl_kembali->translatedFormat('d M Y') }}</td>
      <td><x-status :status="$p->status" :terlambat="$p->terlambat"/></td></tr>
  @empty
    <tr><td colspan="5" class="empty">Belum ada data peminjaman.</td></tr>
  @endforelse
  </tbody></table></div></div>
{{ $list->links() }}
@endsection
