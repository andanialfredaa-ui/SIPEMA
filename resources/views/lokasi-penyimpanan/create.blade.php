@extends('layout')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Tambah Lokasi Penyimpanan</h2>
        <a href="{{ route('lokasi-penyimpanan.index') }}" class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('lokasi-penyimpanan.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Kode Lokasi</label>
                    <input type="text" name="kode_lokasi"
                           class="form-control" value="{{ old('kode_lokasi') }}"
                           placeholder="Contoh: LKS-001" required>
                    @error('kode_lokasi')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Lokasi</label>
                    <input type="text" name="nama_lokasi"
                           class="form-control" value="{{ old('nama_lokasi') }}"
                           placeholder="Contoh: Gudang Utama" required>
                    @error('nama_lokasi')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Gedung</label>
                    <input type="text" name="gedung"
                           class="form-control" value="{{ old('gedung') }}"
                           placeholder="Nama gedung">
                </div>

                <div class="mb-3">
                    <label class="form-label">Ruangan</label>
                    <input type="text" name="ruangan"
                           class="form-control" value="{{ old('ruangan') }}"
                           placeholder="Nama atau nomor ruangan">
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control"
                              rows="3">{{ old('deskripsi') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Simpan Lokasi
                </button>
                <a href="{{ route('lokasi-penyimpanan.index') }}"
                   class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
</div>
@endsection
