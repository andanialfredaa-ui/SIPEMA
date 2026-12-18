@extends('layout')
@section('content')
<article><h1>{{ $barang->exists?'Edit':'Tambah' }} barang</h1>
<form class="entry" method="post" action="{{ $barang->exists?route('barang.update',$barang):route('barang.store') }}">
@csrf
@if($barang->exists)
@method('PUT')
<input type="hidden" name="stok_awal" value="{{ old('stok_awal',$barang->stok) }}">
@endif
<label>Kategori<select required name="kategori_id">
@foreach($kategori as $k)
<option value="{{ $k->id }}" @selected(old('kategori_id',$barang->kategori_id)==$k->id)>{{ $k->nama_kategori }}</option>
@endforeach
</select></label>
@foreach(['kode_aset'=>'Kode aset','nama_barang'=>'Nama barang','stok'=>'Stok tersedia','kondisi_fisik'=>'Kondisi fisik','lokasi_penyimpanan'=>'Lokasi penyimpanan','spesifikasi'=>'Spesifikasi'] as $key=>$label)
<label>{{ $label }}<input required type="{{ $key==='stok'?'number':'text' }}" min="0" name="{{ $key }}" value="{{ old($key,$barang->$key) }}"></label>
@endforeach
<button>Simpan barang</button><a href="{{ route('barang.index') }}">Batal</a></form></article>
@endsection
