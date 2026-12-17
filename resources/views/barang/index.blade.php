@extends('layout')
@section('title', 'Master Data Barang | SIPEMA')
@section('content')
<div class="page-title"><div><h1>Master data barang</h1><p>Kelola seluruh aset kantor. Perubahan jumlah stok dilakukan lewat halaman detail agar tercatat di riwayat stok.</p></div>
  <a class="button" href="{{ route('admin.barang.create') }}">+ Tambah barang baru</a></div>

<form class="toolbar" method="GET">
  <input name="q" placeholder="Cari nama atau kode aset..." value="{{ request('q') }}">
  <select name="kategori"><option value="">Semua kategori</option>
    @foreach($kategoris as $k)<option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>{{ $k->nama_kategori }}</option>@endforeach</select>
  <select name="status"><option value="">Semua kondisi stok</option>
    <option value="menipis" @selected(request('status') === 'menipis')>Stok menipis (≤ 2)</option>
    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option></select>
  <button>Terapkan</button>
</form>

<div class="card"><div class="table-wrap"><table>
  <thead><tr><th>Kode</th><th>Nama barang</th><th>Kategori</th><th class="num">Tersedia / Total</th><th>Kondisi</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @forelse($items as $b)
    <tr><td><b>{{ $b->kode_aset }}</b></td>
      <td><a href="{{ route('barang.show', $b) }}">{{ $b->nama_barang }}</a><br><small>📍 {{ $b->lokasi_penyimpanan }}</small></td>
      <td>{{ $b->kategori->nama_kategori }}</td>
      <td class="num"><b class="{{ $b->stok <= 2 ? 'warn-text' : '' }}">{{ $b->stok }}</b> / {{ $b->stok_total }}</td>
      <td>{{ $b->kondisi_fisik }}</td>
      <td><span class="badge {{ $b->is_active ? 'b-selesai' : 'b-grey' }}">{{ $b->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
      <td><div class="actions">
        <a class="button btn-ghost btn-sm" href="{{ route('barang.show', $b) }}">Detail</a>
        <a class="button btn-ghost btn-sm" href="{{ route('admin.barang.edit', $b) }}">Ubah</a>
        <form method="POST" action="{{ route('admin.barang.destroy', $b) }}" onsubmit="return confirm('Hapus {{ addslashes($b->nama_barang) }}?')">@csrf @method('DELETE')<button class="btn-danger btn-sm">Hapus</button></form>
      </div></td></tr>
  @empty
    <tr><td colspan="7" class="empty">Belum ada barang. <a href="{{ route('admin.barang.create') }}">Tambah barang pertama</a>.</td></tr>
  @endforelse
  </tbody></table></div></div>
{{ $items->links() }}
@endsection
