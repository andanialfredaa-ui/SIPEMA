@extends('layout')
@section('title', 'Ajukan Peminjaman | SIPEMA')
@section('content')
<div class="page-title"><div><h1>Form pengajuan peminjaman</h1><p>Pilih satu atau beberapa barang. Pengajuan akan diperiksa oleh Manager, lalu barang diserahkan oleh Admin Sarpras.</p></div></div>

@if($barangs->isEmpty())
  <div class="card empty">Saat ini tidak ada barang yang tersedia untuk dipinjam.</div>
@else
<form method="POST" action="{{ route('peminjaman.store') }}">@csrf
  <div class="card">
    <h2>1. Barang yang dipinjam</h2>
    <div id="rows"></div>
    <button type="button" class="btn-ghost btn-sm" id="add-row">+ Tambah barang lain</button>
  </div>
  <div class="card">
    <h2>2. Waktu & keperluan</h2>
    <div class="form-grid">
      <label>Tanggal pinjam<input type="date" name="tgl_pinjam" value="{{ old('tgl_pinjam', today()->toDateString()) }}" min="{{ today()->toDateString() }}" required></label>
      <label>Tanggal kembali<input type="date" name="tgl_kembali" value="{{ old('tgl_kembali', today()->addDays(3)->toDateString()) }}" min="{{ today()->toDateString() }}" required></label>
      <label class="full">Keperluan<textarea name="keperluan" placeholder="Contoh: presentasi ke klien di ruang rapat lantai 3" required>{{ old('keperluan') }}</textarea></label>
    </div>
  </div>
  <button>Kirim pengajuan →</button> <a class="button btn-ghost" href="{{ route('home') }}">Batal</a>
</form>

@php
  $itemAwal = old('items') ?: [['barang_id' => $preselect ?: '', 'jumlah' => 1]];
@endphp
<script>
(function () {
  const barangs = {!! json_encode($barangs) !!};
  const awal = {!! json_encode(array_values($itemAwal)) !!};
  const rows = document.getElementById('rows');
  let n = 0;

  function tambah(data) {
    const i = n++;
    const row = document.createElement('div');
    row.className = 'item-row';
    row.innerHTML = '<label>Barang<select name="items[' + i + '][barang_id]" required><option value="">— pilih barang —</option>'
      + barangs.map(b => '<option value="' + b.id + '">' + b.kode_aset + ' · ' + b.nama_barang + ' (tersedia ' + b.stok + ')</option>').join('')
      + '</select><span class="hint"></span></label>'
      + '<label>Jumlah<input type="number" name="items[' + i + '][jumlah]" min="1" value="1" required></label>'
      + '<button type="button" class="rm" title="Hapus baris">✕</button>';
    const sel = row.querySelector('select'), qty = row.querySelector('input'), hint = row.querySelector('.hint');
    sel.value = data.barang_id || '';
    qty.value = data.jumlah || 1;
    const sync = () => {
      const b = barangs.find(x => String(x.id) === sel.value);
      qty.max = b ? b.stok : '';
      hint.textContent = b ? 'Maksimal ' + b.stok + ' unit' : '';
      if (b && +qty.value > b.stok) qty.value = b.stok;
    };
    sel.addEventListener('change', sync); sync();
    row.querySelector('.rm').addEventListener('click', () => { if (rows.children.length > 1) row.remove(); });
    rows.appendChild(row);
  }

  awal.forEach(tambah);
  document.getElementById('add-row').addEventListener('click', () => tambah({}));
})();
</script>
@endif
@endsection
