@extends('layout')
<<<<<<< HEAD
@section('title', 'Katalog Barang | SIPEMA')
@section('content')
<section class="hero">
  <small>PORTAL INVENTARIS DIGITAL</small>
  <h1>Temukan aset yang kamu butuhkan.</h1>
  <p>Cari barang kantor dan cek ketersediaannya. @guest Masuk untuk mengajukan peminjaman. @endguest</p>
</section>

<h2>Katalog barang</h2>
<form class="toolbar" method="get" action="{{ route('home') }}">
  <input name="q" placeholder="Cari nama atau kode barang..." value="{{ request('q') }}">
  <select name="kategori" aria-label="Kategori">
    <option value="">Semua kategori</option>
    @foreach($kategoris as $k)
      <option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>{{ $k->nama_kategori }}</option>
    @endforeach
  </select>
  <label class="check"><input type="checkbox" name="tersedia" value="1" @checked(request()->boolean('tersedia'))> Hanya yang tersedia</label>
  <button>Cari</button>
</form>

<div class="grid">
@forelse($items as $item)
  <article class="item">
    <div class="visual">▣</div>
    <small>{{ $item->kategori->nama_kategori }} · {{ $item->kode_aset }}</small>
    <h3>{{ $item->nama_barang }}</h3>
    <p class="muted">📍 {{ $item->lokasi_penyimpanan }} · {{ $item->kondisi_fisik }}</p>
    <div class="item-foot">
      @if($item->stok > 0)
        <strong class="stock">{{ $item->stok }} unit tersedia</strong>
      @else
        <strong class="stock habis">Stok habis</strong>
      @endif
      @guest
        <a class="button sm" href="{{ route('login') }}">Masuk untuk meminjam</a>
      @else
        @if(($navRole ?? null) === 'pegawai' && $item->stok > 0)
          <a class="button sm" href="{{ route('peminjaman.index') }}">Ajukan pinjam</a>
        @endif
      @endguest
    </div>
  </article>
@empty
  <article class="empty-state" style="grid-column:1/-1">Barang tidak ditemukan. Coba kata kunci atau kategori lain.</article>
@endforelse
</div>
{{ $items->links('pagination::simple-default') }}
=======
@section('content')
<section class="hero"><small>PORTAL INVENTARIS DIGITAL</small><h1>Temukan aset yang kamu butuhkan.</h1><p>Kelola kebutuhan kerja dengan inventaris kantor yang terpusat.</p></section><h2>Katalog barang</h2><form class="search"><input name="q" placeholder="Cari nama barang..." value="{{ request('q') }}"><button>Cari</button></form><div class="grid">@forelse($items as $item)<article><div class="visual">▣</div><small>{{ $item->kategori->nama_kategori }} · {{ $item->kode_aset }}</small><h3>{{ $item->nama_barang }}</h3><p>{{ $item->lokasi_penyimpanan }}</p><strong class="stock">{{ $item->stok }} unit tersedia</strong></article>@empty<p>Barang tidak ditemukan.</p>@endforelse</div>{{ $items->links() }}
>>>>>>> origin/main
@endsection
