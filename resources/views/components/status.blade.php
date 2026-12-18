@props(['status', 'terlambat' => false])
@php
  $label = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dipinjam' => 'Dipinjam', 'dikembalikan' => 'Dikembalikan'][$status] ?? ucfirst($status);
@endphp
<span class="badge b-{{ $status }}">{{ $label }}</span>@if($terlambat) <span class="badge b-terlambat">Terlambat</span>@endif
