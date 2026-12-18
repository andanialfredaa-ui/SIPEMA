<<<<<<< HEAD
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'SIPEMA | Inventaris Kantor')</title>
<link rel="stylesheet" href="{{ asset('sipema.css') }}">
</head>
<body>
<header>
  <a class="brand" href="{{ route('home') }}">▣ SIPEMA <small>Inventaris Kantor</small></a>
  <nav aria-label="Navigasi utama">
    <a href="{{ route('home') }}" @class(['on' => request()->routeIs('home')])>Katalog</a>
    @auth
      @if($navRole)
        <a href="{{ route('dashboard') }}" @class(['on' => request()->routeIs('dashboard')])>Dashboard</a>
        @if($navRole === 'admin')
          <a href="{{ route('barang.index') }}" @class(['on' => request()->routeIs('barang.*')])>Barang</a>
          <a href="{{ route('kategori.index') }}" @class(['on' => request()->routeIs('kategori.*')])>Kategori</a>
          <a href="{{ route('serah-terima.index') }}" @class(['on' => request()->routeIs('serah-terima.*')])>Serah Terima @if($navSerah)<span class="count">{{ $navSerah }}</span>@endif</a>
          <a href="{{ route('pengembalian.index') }}" @class(['on' => request()->routeIs('pengembalian.*')])>Pengembalian @if($navTerlambat)<span class="count merah" title="Terlambat kembali">{{ $navTerlambat }}</span>@endif</a>
        @elseif($navRole === 'manager')
          <a href="{{ route('peminjaman.index') }}" @class(['on' => request()->routeIs('peminjaman.*')])>Persetujuan @if($navMenunggu)<span class="count">{{ $navMenunggu }}</span>@endif</a>
        @elseif($navRole === 'pegawai')
          <a href="{{ route('peminjaman.index') }}" @class(['on' => request()->routeIs('peminjaman.*')])>Peminjaman Saya</a>
        @endif
      @endif
      <form method="POST" action="{{ route('logout') }}" class="logout">
        @csrf
        <button title="{{ auth()->user()->name }}">Keluar ({{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }})</button>
      </form>
    @else
      <a href="{{ route('register') }}">Daftar</a>
      <a class="button" href="{{ route('login') }}">Masuk</a>
    @endauth
  </nav>
</header>
<main>
  @if($errors->any())<div class="error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @if(session('ok'))<p role="status">{{ session('ok') }}</p>@endif
  @yield('content')
</main>
<footer>SIPEMA • Sistem Peminjaman & Inventaris Barang Kantor</footer>
</body>
</html>
=======
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>SIPEMA | Inventaris Kantor</title><link rel="stylesheet" href="{{ asset('sipema.css') }}"></head><body><header><a class="brand" href="{{ route('home') }}">▣ SIPEMA <small>Inventaris Kantor</small></a><nav><a href="/">Katalog</a>@auth <a href="/dashboard">Dashboard</a><form method="POST" action="/logout">@csrf<button>Keluar</button></form>@else <a href="/register">Daftar</a><a class="button" href="/login">Masuk</a>@endauth</nav></header><main>@if($errors->any())<div class="error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif @yield('content')</main><footer>SIPEMA • Sistem Peminjaman & Inventaris Barang Kantor</footer></body></html>
>>>>>>> origin/main
