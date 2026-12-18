<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>SIPEMA | Inventaris Kantor</title><link rel="stylesheet" href="{{ asset('sipema.css') }}"></head><body><header><a class="brand" href="{{ route('home') }}">▣ SIPEMA <small>Inventaris Kantor</small></a><nav><a href="/">Katalog</a>@auth <a href="/dashboard">Dashboard</a><form method="POST" action="/logout">@csrf<button>Keluar</button></form>@else <a href="/register">Daftar</a><a class="button" href="/login">Masuk</a>@endauth</nav></header><main>@if($errors->any())<div class="error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif @if(session('ok'))<p role="status">{{ session('ok') }}</p>@endif
@auth
@if(auth()->user()->status_akun==='aktif')
<p>
@switch(auth()->user()->role?->nama)
@case('admin')
<a class="button" href="{{ route('barang.index') }}">Kelola barang</a>
@break
@case('manager')
<a class="button" href="{{ route('peminjaman.index') }}">Tinjau pengajuan</a>
@break
@case('pegawai')
<a class="button" href="{{ route('peminjaman.index') }}">Peminjaman saya</a>
@break
@endswitch
</p>
@endif
@endauth
@yield('content')</main><footer>SIPEMA • Sistem Peminjaman & Inventaris Barang Kantor</footer></body></html>
