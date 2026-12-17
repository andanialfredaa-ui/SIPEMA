@extends('layout')
@section('title', ($kategori->exists ? 'Edit' : 'Tambah').' Kategori | SIPEMA')
@section('content')
<article>
  <h1>{{ $kategori->exists ? 'Edit' : 'Tambah' }} kategori</h1>
  <form class="entry" method="post" action="{{ $kategori->exists ? route('kategori.update', $kategori) : route('kategori.store') }}">
    @csrf
    @if($kategori->exists) @method('PUT') @endif
    <label>Nama kategori
      <input name="nama_kategori" value="{{ old('nama_kategori', $kategori->nama_kategori) }}" maxlength="255" required autofocus>
    </label>
    <label>Deskripsi (opsional)
      <textarea name="deskripsi" maxlength="1000">{{ old('deskripsi', $kategori->deskripsi) }}</textarea>
    </label>
    <div class="actions">
      <button>Simpan kategori</button>
      <a class="button ghost" href="{{ route('kategori.index') }}">Batal</a>
    </div>
  </form>
</article>
@endsection
