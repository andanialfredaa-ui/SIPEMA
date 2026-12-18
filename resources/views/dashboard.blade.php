@extends('layout')
<<<<<<< HEAD
@section('title', 'Dashboard | SIPEMA')
@section('content')
@php $user = auth()->user(); @endphp
<section class="hero">
  <small>{{ strtoupper($peran === 'admin' ? 'Admin Sarpras' : $peran) }}</small>
  <h1>Halo, {{ $user->name }}</h1>
  <p>
    @if($peran === 'admin') Pantau stok, serahkan barang yang sudah disetujui, dan terima pengembalian.
    @elseif($peran === 'manager') Periksa pengajuan peminjaman dan putuskan setuju atau tolak.
    @else Ajukan peminjaman dan pantau statusnya dari sini. @endif
  </p>
</section>

@if($peran === 'pegawai' && $terlambat > 0)
  <div class="error"><strong>{{ $terlambat }} peminjaman Anda sudah melewati batas kembali.</strong> Segera kembalikan barangnya ke Admin Sarpras.</div>
@endif

<div class="stats">
  @foreach($stats as [$label, $nilai, $warna])
    <div class="stat {{ $warna }}"><b>{{ $nilai }}</b><span>{{ $label }}</span></div>
  @endforeach
</div>

<div class="actions spaced">
  @if($peran === 'admin')
    <a class="button" href="{{ route('serah-terima.index') }}">Serah terima</a>
    <a class="button" href="{{ route('pengembalian.index') }}">Pengembalian</a>
    <a class="button ghost" href="{{ route('barang.create') }}">+ Tambah barang</a>
    <a class="button ghost" href="{{ route('kategori.index') }}">Kategori</a>
  @elseif($peran === 'manager')
    <a class="button" href="{{ route('peminjaman.index') }}">Tinjau pengajuan</a>
  @else
    <a class="button" href="{{ route('peminjaman.index') }}">Ajukan / lihat peminjaman</a>
  @endif
  <a class="button ghost" href="{{ route('home') }}">Lihat katalog</a>
</div>

<div class="grid two">
@if($peran === 'admin')
  <article>
    <h2>📦 Antrian serah terima</h2>
    @forelse($antrian as $p)
      <a class="row-link" href="{{ route('serah-terima.index') }}">
        <span><strong>{{ $p->barang->nama_barang }}</strong> × {{ $p->jumlah }}<br><small>{{ $p->pemohon->name }}</small></span>
        <small>ambil {{ \App\Support\Tanggal::tampil($p->tanggal_pinjam, 'd M') }}</small>
      </a>
    @empty <p class="muted">Tidak ada antrian.</p> @endforelse
  </article>
  <article>
    <h2>🔁 Sedang dipinjam</h2>
    @forelse($dipinjam as $p)
      <a class="row-link" href="{{ route('pengembalian.index') }}">
        <span><strong>{{ $p->barang->nama_barang }}</strong> × {{ $p->jumlah }}<br><small>{{ $p->pemohon->name }}</small></span>
        <span><small>kembali {{ \App\Support\Tanggal::tampil($p->tanggal_kembali, 'd M') }}</small> @if($p->terlambat)<span class="badge b-terlambat">Terlambat</span>@endif</span>
      </a>
    @empty <p class="muted">Tidak ada barang yang sedang dipinjam.</p> @endforelse
  </article>
  <article>
    <h2>📉 Stok menipis</h2>
    @forelse($menipis as $b)
      <a class="row-link" href="{{ route('barang.edit', $b) }}">
        <span><strong>{{ $b->nama_barang }}</strong><br><small>{{ $b->kode_aset }}</small></span>
        <strong class="{{ $b->stok === 0 ? 'bad-text' : 'warn-text' }}">sisa {{ $b->stok }}</strong>
      </a>
    @empty <p class="muted">Semua stok aman.</p> @endforelse
  </article>
@elseif($peran === 'manager')
  <article>
    <h2>📥 Antrian persetujuan</h2>
    @forelse($antrian as $p)
      <a class="row-link" href="{{ route('peminjaman.index') }}">
        <span><strong>{{ $p->barang->nama_barang }}</strong> × {{ $p->jumlah }}<br><small>{{ $p->pemohon->name }}</small></span>
        <small>{{ $p->created_at->diffForHumans() }}</small>
      </a>
    @empty <p class="muted">Tidak ada pengajuan yang menunggu.</p> @endforelse
  </article>
@else
  <article>
    <h2>🧾 Peminjaman terakhir</h2>
    @forelse($riwayat as $p)
      <a class="row-link" href="{{ route('peminjaman.index') }}">
        <span><strong>{{ $p->barang->nama_barang }}</strong> × {{ $p->jumlah }}<br><small>{{ \App\Support\Tanggal::tampil($p->tanggal_pinjam, 'd M') }} – {{ \App\Support\Tanggal::tampil($p->tanggal_kembali, 'd M Y') }}</small></span>
        <x-status :status="$p->status" :terlambat="$p->terlambat"/>
      </a>
    @empty <p class="muted">Belum ada peminjaman. <a href="{{ route('peminjaman.index') }}">Ajukan sekarang</a>.</p> @endforelse
  </article>
@endif
</div>
=======
@section('content')
<section class="hero"><small>{{ strtoupper(auth()->user()->role->nama) }}</small><h1>Halo, {{ auth()->user()->name }}</h1><p>Selamat datang di pusat inventaris SIPEMA.</p></section><div class="grid"><article><small>Jenis aset</small><h1>{{ $total }}</h1></article><article><small>Unit tersedia</small><h1>{{ $stok }}</h1></article><article><small>Hak akses</small><h2>{{ ucfirst(auth()->user()->role->nama) }}</h2></article></div><p><a class="button" href="/">Lihat katalog</a></p>
>>>>>>> origin/main
@endsection
