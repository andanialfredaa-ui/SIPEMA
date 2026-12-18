@extends('layout')

@section('content')
<div class="container">
    <h2>Buat Laporan Kerusakan Barang</h2>

    @if($errors->any())
        <div class="error">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('laporan-kerusakan.store') }}" enctype="multipart/form-data">
        @csrf

        <p>
            <label>Barang yang Rusak</label><br>
            <select name="barang_id" required>
                <option value="">-- Pilih Barang --</option>
                @foreach($barang as $item)
                    <option value="{{ $item->id }}">{{ $item->kode_aset }} - {{ $item->nama_barang }}</option>
                @endforeach
            </select>
        </p>

        <p>
            <label>Judul Laporan</label><br>
            <input type="text" name="judul_laporan" required>
        </p>

        <p>
            <label>Deskripsi Kerusakan</label><br>
            <textarea name="deskripsi_kerusakan" required></textarea>
        </p>

        <p>
            <label>Tanggal Kerusakan</label><br>
            <input type="date" name="tanggal_kerusakan" required>
        </p>

        <p>
            <label>Foto Kerusakan (Opsional)</label><br>
            <input type="file" name="foto" accept="image/*">
        </p>

        <button type="submit">Kirim Laporan</button>
    </form>
</div>
@endsection
