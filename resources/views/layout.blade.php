<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIPEMA | Inventaris Kantor</title>
    <link rel="stylesheet" href="{{ asset('sipema.css') }}">
</head>

<body>
    <header>
        <a class="brand" href="{{ route('home') }}">
            ▣ SIPEMA
            <small>Inventaris Kantor</small>
        </a>

        <nav>
            <a href="{{ route('home') }}">Katalog</a>

            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>

                @if(auth()->user()->role && auth()->user()->role->nama === 'admin')
                    <a href="{{ route('lokasi-penyimpanan.index') }}">
                        Lokasi Penyimpanan
                    </a>
                @endif

                <form method="POST" action="{{ route('logout') }}">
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
            <div class="success">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer>
        SIPEMA • Sistem Peminjaman & Inventaris Barang Kantor
    </footer>
</body>
</html>
