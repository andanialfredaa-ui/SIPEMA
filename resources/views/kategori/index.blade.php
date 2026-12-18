@extends('layout')
@section('title', 'Kategori Barang | SIPEMA')
@section('content')
<div class="page-head">
  <div><h1>Kategori barang</h1><p class="muted">Master pengelompokan aset. Kategori dipakai di form barang dan filter katalog.</p></div>
  <a class="button" href="{{ route('kategori.create') }}">+ Tambah kategori</a>
</div>

<form class="toolbar" method="get">
  <input name="q" placeholder="Cari nama kategori..." value="{{ request('q') }}">
  <button>Cari</button>
</form>

<article class="table-card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama kategori</th><th>Deskripsi</th><th class="num">Jumlah barang</th><th></th></tr></thead>
      <tbody>
      @forelse($items as $k)
        <tr>
          <td><strong>{{ $k->nama_kategori }}</strong></td>
          <td>{{ $k->deskripsi ?: '—' }}</td>
          <td class="num">{{ $k->barang_count }}</td>
          <td>
            <div class="actions">
              <a class="button ghost sm" href="{{ route('kategori.edit', $k) }}">Edit</a>
              <form method="post" action="{{ route('kategori.destroy', $k) }}" onsubmit="return confirm('Hapus kategori {{ addslashes($k->nama_kategori) }}?')">
                @csrf @method('DELETE')
                <button class="danger sm">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="empty">Belum ada kategori.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</article>
{{ $items->links('pagination::simple-default') }}
@endsection
