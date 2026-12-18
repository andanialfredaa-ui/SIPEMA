<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transaksi 3: Serah Terima Barang (admin).
 * disetujui -> dipinjam. Stok TIDAK berubah di tahap ini: sudah dipotong saat persetujuan manager.
 */
class SerahTerimaController extends Controller
{
    public function index()
    {
        $menunggu = Peminjaman::with(['pemohon', 'barang.kategori', 'pemeriksa'])
            ->where('status', 'disetujui')->orderBy('tanggal_pinjam')->orderBy('id')->paginate(10);
        $terbaru = Peminjaman::with(['pemohon', 'barang', 'penyerah'])
            ->whereNotNull('diserahkan_pada')->latest('diserahkan_pada')->limit(8)->get();

        return view('serah-terima', compact('menunggu', 'terbaru'));
    }

    public function store(Request $r, Peminjaman $peminjaman)
    {
        $bag = "p{$peminjaman->id}"; // pesan error tampil di kartu pengajuan yang bersangkutan
        $data = $r->validateWithBag($bag, ['catatan_serah_terima' => 'nullable|string|max:1000']);

        DB::transaction(function () use ($r, $data, $peminjaman, $bag) {
            $p = Peminjaman::lockForUpdate()->findOrFail($peminjaman->id);
            if ($p->status !== 'disetujui') {
                throw ValidationException::withMessages(['status' => "Pengajuan #{$p->id} berstatus {$p->status}, hanya yang disetujui yang bisa diserahterimakan."])->errorBag($bag);
            }
            $updated = Peminjaman::whereKey($p->id)->where('status', 'disetujui')->update([
                'status' => 'dipinjam',
                'diserahkan_oleh' => $r->user()->id,
                'diserahkan_pada' => now(),
                'catatan_serah_terima' => $data['catatan_serah_terima'] ?? null,
            ]);
            if (!$updated) {
                throw ValidationException::withMessages(['status' => "Pengajuan #{$p->id} sudah diproses."])->errorBag($bag);
            }
        }, 3);

        return to_route('serah-terima.index')->with('ok', "Serah terima pengajuan #{$peminjaman->id} dicatat. Stok tidak berubah karena sudah dipotong saat persetujuan.");
    }
}
