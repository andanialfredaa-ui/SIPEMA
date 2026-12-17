<?php

namespace App\Http\Controllers;

use App\Models\LokasiPenyimpanan;
use Illuminate\Http\Request;

class LokasiPenyimpananController extends Controller
{
    public function index()
    {
        $lokasi = LokasiPenyimpanan::latest()->paginate(10);

        return view('lokasi-penyimpanan.index', compact('lokasi'));
    }

    public function create()
    {
        return view('lokasi-penyimpanan.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_lokasi' => 'required|string|max:50|unique:lokasi_penyimpanan,kode_lokasi',
            'nama_lokasi' => 'required|string|max:255',
            'gedung' => 'nullable|string|max:255',
            'ruangan' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
        ]);

        LokasiPenyimpanan::create($validated);

        return redirect()->route('lokasi-penyimpanan.index')
            ->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function show(LokasiPenyimpanan $lokasiPenyimpanan)
    {
        return redirect()->route('lokasi-penyimpanan.edit', $lokasiPenyimpanan->id);
    }

    public function edit(LokasiPenyimpanan $lokasiPenyimpanan)
    {
        return view('lokasi-penyimpanan.edit', compact('lokasiPenyimpanan'));
    }

    public function update(Request $request, LokasiPenyimpanan $lokasiPenyimpanan)
    {
        $validated = $request->validate([
            'kode_lokasi' => 'required|string|max:50|unique:lokasi_penyimpanan,kode_lokasi,' . $lokasiPenyimpanan->id,
            'nama_lokasi' => 'required|string|max:255',
            'gedung' => 'nullable|string|max:255',
            'ruangan' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
        ]);

        $lokasiPenyimpanan->update($validated);

        return redirect()->route('lokasi-penyimpanan.index')
            ->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroy(LokasiPenyimpanan $lokasiPenyimpanan)
    {
        $lokasiPenyimpanan->delete();

        return redirect()->route('lokasi-penyimpanan.index')
            ->with('success', 'Lokasi berhasil dihapus.');
    }
}
