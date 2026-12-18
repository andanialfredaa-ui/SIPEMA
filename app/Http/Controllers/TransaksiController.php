<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;

/** Halaman kerja Admin Sarpras: transaksi serah terima dan transaksi pengembalian. */
class TransaksiController extends Controller
{
    /** Pengajuan yang sudah disetujui manager dan menunggu barang fisik diserahkan. */
    public function serahTerima()
    {
        $list = Peminjaman::with(['pemohon', 'manager', 'details.barang'])
            ->where('status', 'approved')->orderBy('tgl_pinjam')->orderBy('approved_at')->get();

        $selesaiHariIni = Peminjaman::with(['pemohon', 'details.barang'])
            ->whereIn('status', ['dipinjam', 'selesai'])->whereDate('diserahkan_at', today())->latest('diserahkan_at')->get();

        return view('transaksi.serah-terima', ['list' => $list, 'selesaiHariIni' => $selesaiHariIni]);
    }

    /** Barang yang sedang dipinjam, yang terlambat tampil paling atas. */
    public function pengembalian()
    {
        $list = Peminjaman::with(['pemohon', 'details.barang'])
            ->where('status', 'dipinjam')->orderBy('tgl_kembali')->get();

        $baruKembali = Peminjaman::with(['pemohon', 'details.barang'])
            ->where('status', 'selesai')->latest('dikembalikan_at')->limit(8)->get();

        return view('transaksi.pengembalian', ['list' => $list, 'baruKembali' => $baruKembali]);
    }
}
