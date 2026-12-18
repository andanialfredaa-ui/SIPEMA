@extends('layout')
<<<<<<< HEAD
@section('title', 'Masuk | SIPEMA')
@section('content')
<section class="auth">
  <small>PORTAL AKSES</small>
  <h1>Selamat datang kembali</h1>
  <p>Masuk ke akun SIPEMA Anda. Sistem otomatis menampilkan menu sesuai role (Admin Sarpras, Manager, Pegawai).</p>
  <form method="POST" action="{{ route('login') }}">@csrf
    <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
    <label>Kata sandi<input type="password" name="password" required></label>
    <button>Masuk ke sistem →</button>
  </form>
  <p>Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai pegawai</a></p>
  @if(app()->environment('local'))
  <p class="hint" style="margin-top:18px;padding-top:14px;border-top:1px solid var(--line)"><b>Akun demo</b> (hanya tampil di mode local; kata sandi <code>Sipema123!</code>):<br>
    admin.sarpras@sipema.ac.id · budi.manager@sipema.ac.id · rian.pegawai@sipema.ac.id</p>
  @endif
</section>
=======
@section('content')
<section class="auth"><small>PORTAL AKSES</small><h1>Selamat datang kembali</h1><p>Masuk ke akun SIPEMA Anda.</p><form method="POST">@csrf<label>Email<input type="email" name="email" value="{{ old('email') }}" required></label><label>Kata sandi<input type="password" name="password" required></label><button>Masuk ke sistem →</button></form><p>Belum punya akun? <a href="/register">Daftar</a></p></section>
>>>>>>> origin/main
@endsection
