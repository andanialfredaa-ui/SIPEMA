<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class LaporanPeminjamanController extends Controller
{
    public function index()
    {
        // Rekap jumlah transaksi dan total barang berdasarkan status
        $rekapStatus = DB::table('peminjaman')
            ->select(
                'status',
                DB::raw('COUNT(*) as jumlah_transaksi'),
                DB::raw('SUM(jumlah) as total_barang')
            )
            ->groupBy('status')
            ->get();

        // Rekap peminjaman berdasarkan barang
        $rekapBarang = DB::table('peminjaman')
            ->join('barang', 'peminjaman.barang_id', '=', 'barang.id')
            ->select(
                'barang.kode_aset',
                'barang.nama_barang',
                DB::raw('COUNT(peminjaman.id) as jumlah_transaksi'),
                DB::raw('SUM(peminjaman.jumlah) as total_barang')
            )
            ->groupBy('barang.id', 'barang.kode_aset', 'barang.nama_barang')
            ->orderByDesc('jumlah_transaksi')
            ->get();

        return view('laporan-peminjaman.index', compact(
            'rekapStatus',
            'rekapBarang'
        ));
    }
}
