
@extends('layout')

@section('content')
<div class="container">
    <h2>Laporan Rekap Peminjaman Barang</h2>

    <h3>Rekap Berdasarkan Status</h3>

    <table border="1" cellpadding="10" cellspacing="0">
        <thead>
            <tr>
                <th>Status</th>
                <th>Jumlah Transaksi</th>
                <th>Total Barang Dipinjam</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekapStatus as $item)
                <tr>
                    <td>{{ ucfirst($item->status) }}</td>
                    <td>{{ $item->jumlah_transaksi }}</td>
                    <td>{{ $item->total_barang ?? 0 }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">Belum ada data peminjaman.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h3>Rekap Berdasarkan Barang</h3>

    <table border="1" cellpadding="10" cellspacing="0">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Aset</th>
                <th>Nama Barang</th>
                <th>Jumlah Transaksi</th>
                <th>Total Barang Dipinjam</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekapBarang as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->kode_aset }}</td>
                    <td>{{ $item->nama_barang }}</td>
                    <td>{{ $item->jumlah_transaksi }}</td>
                    <td>{{ $item->total_barang }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Belum ada data peminjaman.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
