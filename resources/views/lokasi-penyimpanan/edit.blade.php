@extends('layout')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Edit Lokasi Penyimpanan</h2>
        <a href="{{ route('lokasi-penyimpanan.index') }}" class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('lokasi-penyimpanan.update', $lokasiPenyimpanan->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Kode Lokasi</label>
                    <input type="text" name="kode_lokasi" class="form-control"
                           value="{{ old('kode_lokasi', $lokasiPenyimpanan->kode_lokasi) }}" required>
                    @error('kode_lokasi')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Lokasi</label>
                    <input type="text" name="nama_lokasi" class="form-control"
                           value="{{ old('nama_lokasi', $lokasiPenyimpanan->nama_lokasi) }}" required>
                    @error('nama_lokasi')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Gedung</label>
                    <input type="text" name="gedung" class="form-control"
                           value="{{ old('gedung', $lokasiPenyimpanan->gedung) }}">
                </div>

                <div class="mb-3">
                    <label class="form-label">Ruangan</label>
                    <input type="text" name="ruangan" class="form-control"
                           value="{{ old('ruangan', $lokasiPenyimpanan->ruangan) }}">
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3">{{ old('deskripsi', $lokasiPenyimpanan->deskripsi) }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">Update Lokasi</button>
                <a href="{{ route('lokasi-penyimpanan.index') }}" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</div>
@endsection
