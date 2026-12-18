@extends('layout')

@section('content')
<div class="container">
    <h2>Laporan Kerusakan Barang</h2>

    @if(session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Barang</th>
                <th>Pelapor</th>
                <th>Judul Laporan</th>
                <th>Tanggal</th>
                <th>Status</th>
                @if(auth()->user()->role->nama === 'admin')
                    <th>Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($laporan as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->barang->nama_barang ?? '-' }}</td>
                    <td>{{ $item->pelapor->name ?? '-' }}</td>
                    <td>{{ $item->judul_laporan }}</td>
                    <td>{{ $item->tanggal_kerusakan }}</td>
                    <td>{{ ucfirst($item->status) }}</td>

                    @if(auth()->user()->role->nama === 'admin')
                        <td>
                            <form method="POST" action="{{ route('laporan-kerusakan.update', $item->id) }}">
                                @csrf
                                @method('PATCH')

                                <select name="status">
                                    <option value="menunggu" @selected($item->status === 'menunggu')>Menunggu</option>
                                    <option value="diproses" @selected($item->status === 'diproses')>Diproses</option>
                                    <option value="selesai" @selected($item->status === 'selesai')>Selesai</option>
                                </select>

                                <input type="text" name="catatan_admin"
                                    value="{{ $item->catatan_admin }}"
                                    placeholder="Catatan admin">

                                <button type="submit">Simpan</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="7">Belum ada laporan kerusakan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $laporan->links() }}
</div>
@endsection