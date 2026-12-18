@extends('layout')
@section('title', $barang->nama_barang.' | SIPEMA')
@section('content')
@php $u = auth()->user(); $kelola = $u && $u->isAdmin(); @endphp
<div class="page-title"><div><small>{{ $barang->kategori->nama_kategori }} · {{ $barang->kode_aset }}</small><h1>{{ $barang->nama_barang }}
    @unless($barang->is_active)<span class="badge b-grey">Nonaktif</span>@endunless</h1></div>
  <div class="actions">
    @if($u && $u->isPegawai() && $barang->is_active && $barang->stok > 0)<a class="button" href="{{ route('peminjaman.create', ['barang' => $barang->id]) }}">Ajukan pinjam</a>@endif
    @if($kelola)<a class="button btn-ghost" href="{{ route('admin.barang.edit', $barang) }}">Ubah data</a>@endif
    <a class="button btn-ghost" href="{{ $kelola ? route('admin.barang.index') : route('home') }}">← Kembali</a>
  </div></div>

<div class="grid two">
  <div class="card">
    <div class="visual" style="height:220px">@if($barang->foto_url)<img src="{{ $barang->foto_url }}" alt="{{ $barang->nama_barang }}">@else ▣ @endif</div>
    <div class="stats" style="margin:0 0 16px">
      <div class="stat stok"><b>{{ $barang->stok }}</b><span>Tersedia</span></div>
      <div class="stat dipinjam"><b>{{ $barang->sedang_keluar }}</b><span>Sedang keluar</span></div>
      <div class="stat"><b>{{ $barang->stok_total }}</b><span>Total aset</span></div>
    </div>
    <dl class="kv">
      <dt>Kondisi fisik</dt><dd>{{ $barang->kondisi_fisik }}</dd>
      <dt>Lokasi</dt><dd>{{ $barang->lokasi_penyimpanan }}</dd>
      <dt>Spesifikasi</dt><dd>{{ $barang->spesifikasi }}</dd>
      @if($barang->pembuat)<dt>Didaftarkan oleh</dt><dd>{{ $barang->pembuat->name }}, {{ $barang->created_at->translatedFormat('d M Y') }}</dd>@endif
    </dl>
  </div>

  <div>
    @if($kelola)
    <div class="card"><h2>Penyesuaian stok</h2>
      <form method="POST" action="{{ route('admin.barang.stok', $barang) }}" class="inline-form">@csrf
        <label>Aksi<select name="arah"><option value="tambah">Tambah stok</option><option value="kurang">Kurangi stok</option></select></label>
        <label>Jumlah<input type="number" name="jumlah" min="1" value="1" required></label>
        <label style="flex:2">Keterangan<input name="keterangan" placeholder="Pembelian baru, barang rusak, dll." maxlength="200"></label>
        <button>Simpan</button>
      </form></div>
    @endif

    @if($mutasi)
    <div class="card"><h2>Riwayat stok</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Waktu</th><th>Jenis</th><th class="num">Jumlah</th><th class="num">Stok</th></tr></thead>
        <tbody>@forelse($mutasi as $m)
          <tr><td>{{ $m->created_at->translatedFormat('d M Y H:i') }}<br><small>{{ $m->user?->name ?? 'sistem' }}</small></td>
            <td>{{ \App\Models\StokMutasi::JENIS[$m->jenis] ?? $m->jenis }}<br><small>{{ $m->keterangan }}</small></td>
            <td class="num">{{ in_array($m->jenis, ['dipinjam', 'kurang_stok', 'hilang']) ? '−' : '+' }}{{ $m->jumlah }}</td>
            <td class="num">{{ $m->stok_sebelum }} → {{ $m->stok_sesudah }}</td></tr>
        @empty<tr><td colspan="4" class="empty">Belum ada mutasi.</td></tr>@endforelse</tbody>
      </table></div></div>
    @endif
  </div>
</div>

<div class="card">
  <h2>Peminjaman barang ini</h2>
  @if($peminjaman === null)
    <p class="empty"><a href="{{ route('login') }}">Masuk</a> untuk melihat riwayat peminjaman barang ini.</p>
  @else
  <div class="table-wrap"><table>
    <thead><tr><th>Kode</th><th>Pemohon</th><th class="num">Jumlah</th><th>Periode</th><th>Status</th></tr></thead>
    <tbody>@forelse($peminjaman as $d)
      <tr><td><a href="{{ route('peminjaman.show', $d->peminjaman) }}">{{ $d->peminjaman->kode_peminjaman }}</a></td><td>{{ $d->peminjaman->pemohon->name }}</td>
        <td class="num">{{ $d->jumlah }}</td><td>{{ $d->peminjaman->tgl_pinjam->translatedFormat('d M') }} → {{ $d->peminjaman->tgl_kembali->translatedFormat('d M Y') }}</td>
        <td><x-status :status="$d->peminjaman->status" :terlambat="$d->peminjaman->terlambat"/></td></tr>
    @empty<tr><td colspan="5" class="empty">Belum pernah dipinjam.</td></tr>@endforelse</tbody>
  </table></div>
  @endif
</div>
@endsection
