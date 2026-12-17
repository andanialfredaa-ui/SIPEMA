@extends('layout')
@section('title', 'Pusat Aktivitas | SIPEMA')
@section('content')
<div class="page-title"><div><h1>Pusat aktivitas</h1><p>{{ $semua ? 'Jejak seluruh aktivitas pengguna di sistem.' : 'Jejak aktivitas akun Anda.' }}</p></div></div>
<form class="toolbar" method="GET">
  <select name="modul"><option value="">Semua modul</option>
    @foreach(\App\Models\LogAktivitas::MODUL as $k => $label)<option value="{{ $k }}" @selected(request('modul') === $k)>{{ $label }}</option>@endforeach</select>
  <button>Terapkan</button>
</form>
<div class="card"><div class="table-wrap"><table>
  <thead><tr><th>Waktu</th>@if($semua)<th>Pengguna</th>@endif<th>Modul</th><th>Aktivitas</th>@if($semua)<th>IP</th>@endif</tr></thead>
  <tbody>
  @forelse($list as $l)
    <tr><td style="white-space:nowrap">{{ $l->created_at->translatedFormat('d M Y, H:i') }}</td>
      @if($semua)<td>{{ $l->user?->name ?? '—' }}</td>@endif
      <td><span class="badge b-grey">{{ \App\Models\LogAktivitas::MODUL[$l->modul] ?? $l->modul }}</span></td>
      <td>@if($l->modul === 'peminjaman' && $l->referensi_id)<a href="{{ route('peminjaman.show', $l->referensi_id) }}">{{ $l->deskripsi }}</a>
          @elseif($l->modul === 'barang' && $l->referensi_id && \App\Models\Barang::whereKey($l->referensi_id)->exists())<a href="{{ route('barang.show', $l->referensi_id) }}">{{ $l->deskripsi }}</a>
          @else{{ $l->deskripsi }}@endif</td>
      @if($semua)<td><small>{{ $l->ip_address }}</small></td>@endif</tr>
  @empty
    <tr><td colspan="5" class="empty">Belum ada aktivitas.</td></tr>
  @endforelse
  </tbody></table></div></div>
{{ $list->links() }}
@endsection
