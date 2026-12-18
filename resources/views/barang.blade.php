@extends('layout')
@section('content')
<h1>Data barang</h1>
<a class="button" href="{{ route('barang.create') }}">Tambah barang</a>
<div class="grid">
@forelse($items as $b)
<article><small>{{ $b->kode_aset }} · {{ $b->kategori->nama_kategori }}</small>
<h2><a href="{{ route('barang.show',$b) }}">{{ $b->nama_barang }}</a></h2>
<p>{{ $b->stok }} tersedia · {{ $b->lokasi_penyimpanan }}</p>
<a href="{{ route('barang.edit',$b) }}">Edit barang</a>
<form method="post" action="{{ route('barang.destroy',$b) }}" onsubmit="return confirm('Hapus barang ini?')">
@csrf @method('DELETE')
<button class="danger">Hapus</button></form></article>
@empty <p>Belum ada barang.</p> @endforelse
</div>{{ $items->links('pagination::simple-default') }}
@endsection
