<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** CRUD Master 2: Kategori Barang (khusus admin). */
class KategoriController extends Controller
{
    public function index(Request $r)
    {
        $q = mb_strtolower(trim((string) $r->input('q')));
        $items = Kategori::withCount('barang')
            ->when($q !== '', fn ($k) => $k->whereRaw('LOWER(nama_kategori) LIKE ?', ["%{$q}%"]))
            ->orderBy('nama_kategori')->paginate(10)->withQueryString();

        return view('kategori.index', compact('items'));
    }

    public function create()
    {
        return view('kategori.form', ['kategori' => new Kategori]);
    }

    public function store(Request $r)
    {
        $kategori = Kategori::create($this->data($r, new Kategori));

        return to_route('kategori.index')->with('ok', "Kategori {$kategori->nama_kategori} ditambahkan.");
    }

    public function edit(Kategori $kategori)
    {
        return view('kategori.form', compact('kategori'));
    }

    public function update(Request $r, Kategori $kategori)
    {
        $kategori->update($this->data($r, $kategori));

        return to_route('kategori.index')->with('ok', 'Kategori diperbarui.');
    }

    /** Kategori yang masih dipakai barang tidak boleh dihapus (FK juga menjaga di level database). */
    public function destroy(Kategori $kategori)
    {
        return DB::transaction(function () use ($kategori) {
            $k = Kategori::lockForUpdate()->findOrFail($kategori->id);
            $jumlah = $k->barang()->count();
            if ($jumlah > 0) {
                return back()->withErrors(['kategori' => "Kategori {$k->nama_kategori} masih dipakai {$jumlah} barang. Pindahkan barangnya ke kategori lain dulu."]);
            }
            $k->delete();

            return to_route('kategori.index')->with('ok', "Kategori {$k->nama_kategori} dihapus.");
        });
    }

    private function data(Request $r, Kategori $kategori): array
    {
        return $r->validate([
            'nama_kategori' => ['required', 'string', 'max:255', function ($attr, $nilai, $gagal) use ($kategori) {
                $sama = Kategori::whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower(trim($nilai))])
                    ->when($kategori->exists, fn ($q) => $q->whereKeyNot($kategori->id))->exists();
                if ($sama) {
                    $gagal('Nama kategori sudah ada.');
                }
            }],
            'deskripsi' => 'nullable|string|max:1000',
        ]);
    }
}
