@extends('layout')
@section('title', $p->kode_peminjaman.' | SIPEMA')
@section('content')
@php
  $u = auth()->user();
  $langkah = ['Diajukan', 'Disetujui', 'Dipinjam', 'Selesai'];
  $idx = ['pending' => 0, 'approved' => 1, 'dipinjam' => 2, 'selesai' => 3][$p->status] ?? 0;
  $berhenti = in_array($p->status, ['rejected', 'dibatalkan']);
@endphp

<div class="page-title">
  <div><h1>{{ $p->kode_peminjaman }} <x-status :status="$p->status" :terlambat="$p->terlambat"/></h1>
    <p>Diajukan {{ $p->created_at->translatedFormat('d M Y, H:i') }} oleh {{ $p->pemohon->name }}</p></div>
  <a class="button btn-ghost" href="{{ route('peminjaman.index') }}">← Kembali ke daftar</a>
</div>

<div class="card">
  <h2>Tracking status</h2>
  <ol class="stepper">
    @if($berhenti)
      <li class="done" data-n="1">Diajukan</li>
      <li class="stop {{ $p->status === 'dibatalkan' ? 'grey' : '' }}" data-n="2">{{ $p->status === 'rejected' ? 'Ditolak' : 'Dibatalkan' }}</li>
    @else
      @foreach($langkah as $i => $nama)
        <li data-n="{{ $i + 1 }}" class="{{ $i < $idx || $p->status === 'selesai' ? 'done' : ($i === $idx ? 'now' : '') }}">{{ $nama }}</li>
      @endforeach
    @endif
  </ol>
  @if($p->status === 'rejected')<div class="error" style="margin:0"><b>Alasan penolakan:</b> {{ $p->catatan_manager }}</div>@endif
  @if($p->terlambat)<div class="error" style="margin:0"><b>Terlambat {{ $p->tgl_kembali->diffInDays(today()) }} hari</b> — seharusnya kembali {{ $p->tgl_kembali->translatedFormat('d M Y') }}.</div>@endif
</div>

<div class="grid two">
  <div>
    <div class="card">
      <h2>Informasi peminjaman</h2>
      <dl class="kv">
        <dt>Pemohon</dt><dd>{{ $p->pemohon->name }}{{ $p->pemohon->divisi ? ' · '.$p->pemohon->divisi : '' }}</dd>
        <dt>Periode</dt><dd>{{ $p->tgl_pinjam->translatedFormat('d M Y') }} → {{ $p->tgl_kembali->translatedFormat('d M Y') }}</dd>
        <dt>Keperluan</dt><dd>{{ $p->keperluan }}</dd>
        <dt>Manager</dt><dd>{{ $p->manager?->name ?? '—' }} @if($p->approved_at)<small>({{ $p->approved_at->translatedFormat('d M Y, H:i') }})</small>@endif</dd>
        @if($p->status !== 'rejected' && $p->catatan_manager)<dt>Catatan manager</dt><dd>{{ $p->catatan_manager }}</dd>@endif
        <dt>Admin Sarpras</dt><dd>{{ $p->admin?->name ?? '—' }}</dd>
        <dt>Diserahkan</dt><dd>{{ $p->diserahkan_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
        <dt>Dikembalikan</dt><dd>{{ $p->dikembalikan_at?->translatedFormat('d M Y, H:i') ?? '—' }}</dd>
        @if($p->catatan_admin)<dt>Catatan admin</dt><dd>{{ $p->catatan_admin }}</dd>@endif
      </dl>
    </div>

    <div class="card">
      <h2>Barang dipinjam</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Barang</th><th class="num">Jumlah</th>@if($p->status === 'approved')<th class="num">Stok sekarang</th>@endif @if($p->status === 'selesai')<th>Kondisi kembali</th>@endif</tr></thead>
        <tbody>@foreach($p->details as $d)
          <tr><td><a href="{{ route('barang.show', $d->barang) }}">{{ $d->barang->nama_barang }}</a><br><small>{{ $d->barang->kode_aset }} · {{ $d->barang->kategori->nama_kategori }}</small></td>
            <td class="num">{{ $d->jumlah }}</td>
            @if($p->status === 'approved')<td class="num">{{ $d->barang->stok }} @if($d->jumlah > $d->barang->stok)<div class="warn-text">⚠ kurang</div>@endif</td>@endif
            @if($p->status === 'selesai')<td><span class="badge {{ $d->kondisi_kembali === 'baik' ? 'b-selesai' : 'b-rejected' }}">{{ ucfirst($d->kondisi_kembali) }}</span></td>@endif</tr>
        @endforeach</tbody>
      </table></div>
    </div>
  </div>

  <div>
    {{-- ===== Panel aksi sesuai role & status ===== --}}
    @if($u->isPegawai() && $p->user_id === $u->id && $p->status === 'pending')
      <div class="card"><h2>Aksi</h2><p class="muted">Pengajuan masih menunggu manager. Anda masih bisa membatalkannya.</p>
        <form method="POST" action="{{ route('peminjaman.batal', $p) }}" onsubmit="return confirm('Batalkan pengajuan ini?')">@csrf<button class="btn-danger">Batalkan pengajuan</button></form></div>
    @endif

    @if($u->isManager() && $p->status === 'pending')
      <div class="card approval-card"><h2>Keputusan manager</h2>
        <form method="POST">@csrf
          <label>Catatan / alasan <span class="hint" style="display:inline">(wajib bila menolak)</span><textarea name="catatan_manager" maxlength="500"></textarea></label>
          <div class="actions" style="margin-top:12px">
            <button class="btn-ok" formaction="{{ route('approval.setujui', $p) }}">✓ Setujui</button>
            <button class="btn-danger" formaction="{{ route('approval.tolak', $p) }}"
              onclick="const f=this.form.catatan_manager; if(!f.value.trim()){f.focus(); f.placeholder='Alasan penolakan wajib diisi'; return false;}">✕ Tolak</button>
          </div>
        </form></div>
    @endif

    @if($u->isAdmin() && $p->status === 'approved')
      <div class="card"><h2>Serahkan barang</h2><p class="muted">Pastikan barang fisik sudah diberikan ke pemohon. Stok tersedia akan berkurang otomatis.</p>
        <form method="POST" action="{{ route('peminjaman.serahkan', $p) }}" onsubmit="return confirm('Catat barang sudah diserahkan?')">@csrf<button>📦 Catat penyerahan</button></form></div>
    @endif

    @if($u->isAdmin() && $p->status === 'dipinjam')
      <div class="card"><h2>Terima pengembalian</h2>
        <form method="POST" action="{{ route('peminjaman.kembali', $p) }}">@csrf
          @foreach($p->details as $d)
            <label style="margin-bottom:12px">{{ $d->barang->nama_barang }} <small>×{{ $d->jumlah }}</small>
              <select name="kondisi[{{ $d->id }}]" required>
                <option value="baik" @selected(old("kondisi.$d->id") === 'baik')>Baik — kembali ke stok</option>
                <option value="rusak" @selected(old("kondisi.$d->id") === 'rusak')>Rusak — kembali ke stok, tandai rusak</option>
                <option value="hilang" @selected(old("kondisi.$d->id") === 'hilang')>Hilang — keluar dari total aset</option>
              </select></label>
          @endforeach
          <label>Catatan pengembalian<textarea name="catatan_admin" maxlength="500">{{ old('catatan_admin') }}</textarea></label>
          <button style="margin-top:12px" class="btn-ok">✓ Selesaikan peminjaman</button>
        </form></div>
    @endif

    <div class="card">
      <h2>Riwayat status</h2>
      <ul class="timeline">
        @foreach($p->riwayat as $r)
          <li><b><x-status :status="$r->status_baru"/></b>
            <small>{{ $r->created_at->translatedFormat('d M Y, H:i') }} · {{ $r->user?->name ?? 'sistem' }}</small>
            @if($r->catatan)<span class="muted">{{ $r->catatan }}</span>@endif</li>
        @endforeach
      </ul>
    </div>
  </div>
</div>
@endsection
