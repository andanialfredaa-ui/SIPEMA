@extends('layout')
@php $edit = $barang->exists; @endphp
@section('title', ($edit ? 'Ubah' : 'Tambah').' Barang | SIPEMA')
@section('content')
<div class="page-title"><div><h1>{{ $edit ? 'Ubah data barang' : 'Tambah barang baru' }}</h1>
  <p>{{ $edit ? $barang->kode_aset.' · '.$barang->nama_barang : 'Barang baru langsung muncul di katalog dan stok awalnya tercatat di riwayat stok.' }}</p></div>
  <a class="button btn-ghost" href="{{ route('admin.barang.index') }}">← Kembali</a></div>

<form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('admin.barang.update', $barang) : route('admin.barang.store') }}">
  @csrf @if($edit) @method('PUT') @endif
  <div class="card"><div class="form-grid">
    <label>Kode aset<input name="kode_aset" value="{{ old('kode_aset', $barang->kode_aset) }}" placeholder="AST-LTP-003" required></label>
    <label>Nama barang<input name="nama_barang" value="{{ old('nama_barang', $barang->nama_barang) }}" required></label>
    <label>Kategori<select name="kategori_id"><option value="">— pilih kategori —</option>
      @foreach($kategoris as $k)<option value="{{ $k->id }}" @selected(old('kategori_id', $barang->kategori_id) == $k->id)>{{ $k->nama_kategori }}</option>@endforeach</select></label>
    <label>…atau kategori baru<input name="kategori_baru" value="{{ old('kategori_baru') }}" placeholder="Contoh: Peralatan Rapat"><span class="hint">Jika diisi, kategori ini yang dipakai.</span></label>
    @if($edit)
      <label>Stok tersedia / total<input value="{{ $barang->stok }} / {{ $barang->stok_total }}" disabled><span class="hint">Ubah lewat “Penyesuaian stok” di halaman detail.</span></label>
    @else
      <label>Stok awal (unit)<input type="number" name="stok" min="1" value="{{ old('stok', $barang->stok) }}" required></label>
    @endif
    <label>Kondisi fisik<select name="kondisi_fisik">@foreach($kondisi as $k)<option @selected(old('kondisi_fisik', $barang->kondisi_fisik) === $k)>{{ $k }}</option>@endforeach</select></label>
    <label>Lokasi penyimpanan<input name="lokasi_penyimpanan" value="{{ old('lokasi_penyimpanan', $barang->lokasi_penyimpanan) }}" placeholder="Gudang IT" required></label>
    <label>Foto (opsional)<input type="file" name="foto" accept="image/*"><span class="hint">JPG/PNG, maks. 2 MB.@if($edit && $barang->foto) Foto saat ini akan diganti bila memilih file baru.@endif</span></label>
    <label class="full">Spesifikasi / deskripsi<textarea name="spesifikasi">{{ old('spesifikasi', $barang->spesifikasi === '-' ? '' : $barang->spesifikasi) }}</textarea></label>
    @if($edit)<label class="full" style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $barang->is_active))> Barang aktif (tampil di katalog & bisa dipinjam)</label>@endif
  </div></div>
  <button>{{ $edit ? 'Simpan perubahan' : 'Simpan barang baru' }}</button>
</form>
@endsection
