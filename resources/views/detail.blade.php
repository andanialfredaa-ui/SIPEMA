@extends('layout')
@section('content')
<article><small>{{ $barang->kode_aset }} · {{ $barang->kategori->nama_kategori }}</small>
<h1>{{ $barang->nama_barang }}</h1><p>{{ $barang->spesifikasi }}</p>
<p>Stok tersedia {{ $barang->stok }} · {{ $barang->kondisi_fisik }} · {{ $barang->lokasi_penyimpanan }}</p>
<a href="{{ route('barang.edit',$barang) }}">Edit barang</a> · <a href="{{ route('barang.index') }}">Semua barang</a></article>
@endsection
