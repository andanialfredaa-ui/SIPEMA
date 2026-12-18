<?php

namespace App\Http\Controllers;

use App\Models\{Barang, Peminjaman};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transaksi 4: Pengembalian Barang (admin).
 * dipinjam -> dikembalikan. Stok bertambah SEKALI sebesar jumlah unit yang kembali & layak pakai.
 * Unit yang tidak kembali (rusak/hilang) tidak menambah stok dan wajib diberi catatan.
 */
class PengembalianController extends Controller
{
    public function index()
    {
        $dipinjam = Peminjaman::with(['pemohon', 'barang', 'penyerah'])
            ->where('status', 'dipinjam')->orderBy('tanggal_kembali')->orderBy('id')->paginate(10);
        $selesai = Peminjaman::with(['pemohon', 'barang', 'penerima'])
            ->where('status', 'dikembalikan')->latest('dikembalikan_pada')->limit(8)->get();

        return view('pengembalian', compact('dipinjam', 'selesai'));
    }

    public function store(Request $r, Peminjaman $peminjaman)
    {
        $bag = "p{$peminjaman->id}";
        $data = $r->validateWithBag($bag, [
            'jumlah_kembali' => 'required|integer|min:0|max:2147483647',
            'catatan_pengembalian' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($r, $data, $peminjaman, $bag) {
            $p = Peminjaman::lockForUpdate()->findOrFail($peminjaman->id);
            $gagal = fn (string $kolom, string $pesan) => ValidationException::withMessages([$kolom => $pesan])->errorBag($bag);

            if ($p->status !== 'dipinjam') {
                throw $gagal('status', "Pengajuan #{$p->id} berstatus {$p->status}, hanya yang sedang dipinjam yang bisa dikembalikan.");
            }
            if ($data['jumlah_kembali'] > $p->jumlah) {
                throw $gagal('jumlah_kembali', "Jumlah kembali tidak boleh melebihi jumlah dipinjam ({$p->jumlah}).");
            }
            if ($data['jumlah_kembali'] < $p->jumlah && blank($data['catatan_pengembalian'] ?? null)) {
                throw $gagal('catatan_pengembalian', 'Catatan wajib diisi bila ada unit yang tidak kembali (rusak atau hilang).');
            }

            $updated = Peminjaman::whereKey($p->id)->where('status', 'dipinjam')->update([
                'status' => 'dikembalikan',
                'diterima_oleh' => $r->user()->id,
                'dikembalikan_pada' => now(),
                'jumlah_kembali' => $data['jumlah_kembali'],
                'catatan_pengembalian' => $data['catatan_pengembalian'] ?? null,
            ]);
            if (!$updated) {
                throw $gagal('status', "Pengajuan #{$p->id} sudah dikembalikan.");
            }
            // Dijalankan sekali, di dalam transaksi yang sama dengan perubahan status.
            Barang::whereKey($p->barang_id)->increment('stok', $data['jumlah_kembali']);
        }, 3);

        return to_route('pengembalian.index')->with('ok', "Pengembalian pengajuan #{$peminjaman->id} dicatat. Stok bertambah {$data['jumlah_kembali']} unit.");
    }
}
