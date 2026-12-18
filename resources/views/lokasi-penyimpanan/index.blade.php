@extends('layout')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data Lokasi Penyimpanan</h2>
        <a href="{{ route('lokasi-penyimpanan.create') }}" class="btn btn-primary">
            + Tambah Lokasi
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Lokasi</th>
                            <th>Nama Lokasi</th>
                            <th>Gedung</th>
                            <th>Ruangan</th>
                            <th>Deskripsi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lokasi as $item)
                            <tr>
                                <td>{{ $loop->iteration + ($lokasi->currentPage() - 1) * $lokasi->perPage() }}</td>
                                <td>{{ $item->kode_lokasi }}</td>
                                <td>{{ $item->nama_lokasi }}</td>
                                <td>{{ $item->gedung ?? '-' }}</td>
                                <td>{{ $item->ruangan ?? '-' }}</td>
                                <td>{{ $item->deskripsi ?? '-' }}</td>
                                <td>
                                    <a href="{{ route('lokasi-penyimpanan.edit', $item->id) }}"
                                       class="btn btn-warning btn-sm">Edit</a>

                                    <form action="{{ route('lokasi-penyimpanan.destroy', $item->id) }}"
                                          method="POST" class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus lokasi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center">
                                    Belum ada data lokasi penyimpanan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $lokasi->links() }}
        </div>
    </div>
</div>
@endsection
