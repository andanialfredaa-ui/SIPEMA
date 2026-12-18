<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\LaporanKerusakan;
use Illuminate\Http\Request;

class LaporanKerusakanController extends Controller
{
    // Menampilkan daftar laporan
    public function index()
{
    $query = LaporanKerusakan::with(['barang', 'pelapor'])
        ->latest();

    if (auth()->user()->role?->nama === 'pegawai') {
        $query->where('user_id', auth()->id());
    }

    $laporan = $query->paginate(10);

    return view('laporan-kerusakan.index', compact('laporan'));
}

    // Menampilkan form laporan
    public function create()
    {
        $barang = Barang::orderBy('nama_barang')->get();

        return view('laporan-kerusakan.create', compact('barang'));
    }

    // Menyimpan laporan baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'barang_id' => 'required|exists:barang,id',
            'judul_laporan' => 'required|string|max:255',
            'deskripsi_kerusakan' => 'required|string',
            'tanggal_kerusakan' => 'required|date',
            'foto' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('laporan-kerusakan', 'public');
        }

        $validated['user_id'] = auth()->id();

        LaporanKerusakan::create($validated);

        return redirect()->route('laporan-kerusakan.index')
            ->with('success', 'Laporan kerusakan berhasil dikirim.');
    }

    // Memperbarui status laporan oleh admin
    public function update(Request $request, LaporanKerusakan $laporanKerusakan)
    {
        $validated = $request->validate([
            'status' => 'required|in:menunggu,diproses,selesai',
            'catatan_admin' => 'nullable|string',
        ]);

        $laporanKerusakan->update($validated);

        return redirect()->route('laporan-kerusakan.index')
            ->with('success', 'Status laporan berhasil diperbarui.');
    }
}