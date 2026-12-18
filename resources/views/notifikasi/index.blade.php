@extends('layout')
@section('title', 'Notifikasi | SIPEMA')
@section('content')
<div class="page-title"><div><h1>Notifikasi</h1><p>Pemberitahuan terkait pengajuan, persetujuan, penyerahan, dan jatuh tempo.</p></div>
  <div class="actions">
    <a class="button btn-ghost btn-sm" href="{{ route('notifikasi.index', request('tampil') === 'belum' ? [] : ['tampil' => 'belum']) }}">{{ request('tampil') === 'belum' ? 'Tampilkan semua' : 'Hanya belum dibaca' }}</a>
    <form method="POST" action="{{ route('notifikasi.baca-semua') }}">@csrf<button class="btn-sm">Tandai semua dibaca</button></form>
  </div></div>
<div class="card">
  @forelse($list as $n)
    <div class="notif {{ $n->is_read ? '' : 'unread' }}"><span class="ico">{{ $n->ikon }}</span>
      <a class="stretch" href="{{ route('notifikasi.buka', $n) }}"><b>{{ $n->judul }}</b><p>{{ $n->pesan }}</p>
        <small>{{ $n->tipe_label }} · {{ $n->created_at->diffForHumans() }}</small></a></div>
  @empty
    <p class="empty">Tidak ada notifikasi.</p>
  @endforelse
</div>
{{ $list->links() }}
@endsection
