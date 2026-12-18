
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
    <a class="brand" href="{{ route('home') }}">
        ▣ SIPEMA <small>Inventaris Kantor</small>
    </a>
    <nav aria-label="Navigasi utama">
        <a href="{{ route('home') }}" @class(['on' => request()->routeIs('home')])>Katalog</a>
        @auth
            @if(isset($navRole) && $navRole)
                <a href="{{ route('dashboard') }}" @class(['on' => request()->routeIs('dashboard')])>Dashboard</a>
                @if($navRole === 'admin')
                    <a href="{{ route('barang.index') }}">Barang</a>
                    <a href="{{ route('kategori.index') }}">Kategori</a>
                    <a href="{{ route('lokasi-penyimpanan.index') }}">Lokasi Penyimpanan</a>
                    <a href="{{ route('serah-terima.index') }}">Serah Terima</a>
                    <a href="{{ route('pengembalian.index') }}">Pengembalian</a>
                @elseif($navRole === 'manager')
                    <a href="{{ route('peminjaman.index') }}">Persetujuan</a>
                @elseif($navRole === 'pegawai')
                    <a href="{{ route('peminjaman.index') }}">Peminjaman Saya</a>
                @endif
            @endif
            <form method="POST" action="{{ route('logout') }}" class="logout">
                @csrf
                <button type="submit">Keluar</button>
            </form>
        @else
            <a href="{{ route('register') }}">Daftar</a>
            <a class="button" href="{{ route('login') }}">Masuk</a>
        @endauth
    </nav>
</header>

<main>
    @if($errors->any())
        <div class="error">
            @foreach($errors->all() as $e)
                <div>{{ $e }}</div>
            @endforeach
        </div>
    @endif

    @if(session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif

    @if(session('ok'))
        <p role="status">{{ session('ok') }}</p>
    @endif

    @yield('content')
</main>

<footer>
    SIPEMA • Sistem Peminjaman & Inventaris Barang Kantor
</footer>
</body>
</html>
