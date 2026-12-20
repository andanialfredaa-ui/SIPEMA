<?php

namespace App\Http\Controllers;

use App\Models\{Barang, Kategori, Peminjaman, PeminjamanDetail};
use App\Services\BarangService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    public const KONDISI = ['Grade A', 'Grade B', 'Grade C', 'Perlu Perbaikan'];

    public function __construct(private BarangService $service) {}

    /** Halaman 4: detail barang + riwayat stok + daftar peminjaman barang tsb. (publik untuk info dasar). */
    public function show(Request $r, Barang $barang)
    {
        $barang->load('kategori', 'pembuat');
        $user = $r->user();
        $data = ['barang' => $barang, 'peminjaman' => null, 'mutasi' => null];

        if ($user) {
            $data['peminjaman'] = PeminjamanDetail::with(['peminjaman.pemohon'])
                ->where('barang_id', $barang->id)
                ->when($user->isPegawai(), fn ($q) => $q->whereHas('peminjaman', fn ($p) => $p->where('user_id', $user->id)))
                ->latest('id')->limit(15)->get();
        }
        if ($user && ($user->isAdmin() || $user->isManager())) {
            $data['mutasi'] = $barang->mutasi()->with('user')->limit(15)->get();
        }

        return view('barang.show', $data);
    }

    /** Halaman 3: master data barang. */
    public function index(Request $r)
    {
        $items = Barang::with('kategori')
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('nama_barang', 'like', '%'.$r->input('q').'%')
                ->orWhere('kode_aset', 'like', '%'.$r->input('q').'%')))
            ->when($r->filled('kategori'), fn ($q) => $q->where('kategori_id', $r->input('kategori')))
            ->when($r->input('status') === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->when($r->input('status') === 'menipis', fn ($q) => $q->where('stok', '<=', 2))
            ->orderBy('kode_aset')->paginate(10)->withQueryString();

        return view('barang.index', ['items' => $items, 'kategoris' => Kategori::orderBy('nama_kategori')->get()]);
    }

    /** Halaman 6: form tambah barang baru. */
    public function create()
    {
        return view('barang.form', ['barang' => new Barang(['kondisi_fisik' => 'Grade A', 'stok' => 1]), 'kategoris' => Kategori::orderBy('nama_kategori')->get(), 'kondisi' => self::KONDISI]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'kode_aset' => 'required|string|max:30|unique:barang,kode_aset',
            'nama_barang' => 'required|string|max:150',
            'kategori_id' => 'required_without:kategori_baru|nullable|exists:kategori,id',
            'kategori_baru' => 'nullable|string|max:80',
            'stok' => 'required|integer|min:1|max:100000',
            'kondisi_fisik' => ['required', Rule::in(self::KONDISI)],
            'lokasi_penyimpanan' => 'required|string|max:100',
            'spesifikasi' => 'nullable|string|max:2000',
            'foto' => 'nullable|image|max:2048',
        ], ['kategori_id.required_without' => 'Pilih kategori atau isi kategori baru.', 'kode_aset.unique' => 'Kode aset sudah dipakai barang lain.']);

        $foto = $r->file('foto')?->store('barang', 'public');
        $barang = $this->service->buat($r->user(), $data, $foto);

        return redirect()->route('barang.show', $barang)->with('ok', "Barang {$barang->nama_barang} berhasil ditambahkan dengan stok {$barang->stok} unit.");
    }

    public function edit(Barang $barang)
    {
        return view('barang.form', ['barang' => $barang, 'kategoris' => Kategori::orderBy('nama_kategori')->get(), 'kondisi' => self::KONDISI]);
    }

    public function update(Request $r, Barang $barang)
    {
        return DB::transaction(function () use ($r, $barang) {
            $locked = Barang::lockForUpdate()->findOrFail($barang->id);
            if ($r->hasAny(['stok', 'stok_awal'])) {
                $r->validate(['stok_awal' => 'required|integer', 'stok' => 'required|integer|min:0|max:2147483647']);
                if ((int) $locked->stok !== $r->integer('stok_awal')) {
                    throw ValidationException::withMessages(['stok' => 'Stok berubah. Periksa data terbaru sebelum menyimpan.']);
                }
                $delta = $r->integer('stok') - $locked->stok;
                if ($delta) {
                    $locked = $this->service->sesuaikanStok($locked, $r->user(), $delta, 'Perubahan stok melalui edit barang');
                }
            }
            return $this->simpanPerubahan($r, $locked);
        });
    }

    private function simpanPerubahan(Request $r, Barang $barang)
    {
        $data = $r->validate([
            'kode_aset' => ['required', 'string', 'max:30', Rule::unique('barang', 'kode_aset')->ignore($barang->id)],
            'nama_barang' => 'required|string|max:150',
            'kategori_id' => 'required_without:kategori_baru|nullable|exists:kategori,id',
            'kategori_baru' => 'nullable|string|max:80',
            'kondisi_fisik' => ['required', Rule::in(self::KONDISI)],
            'lokasi_penyimpanan' => 'required|string|max:100',
            'spesifikasi' => 'nullable|string|max:2000',
            'foto' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
        ], ['kategori_id.required_without' => 'Pilih kategori atau isi kategori baru.']);

        if (!empty($data['kategori_baru'])) {
            $data['kategori_id'] = Kategori::firstOrCreate(['nama_kategori' => trim($data['kategori_baru'])])->id;
        }
        if ($r->hasFile('foto')) {
            if ($barang->foto) {
                Storage::disk('public')->delete($barang->foto);
            }
            $data['foto'] = $r->file('foto')->store('barang', 'public');
        }
        $data['is_active'] = $r->has('stok_awal') && !$r->has('is_active') ? $barang->is_active : $r->boolean('is_active');
        $data['spesifikasi'] = ($data['spesifikasi'] ?? null) ?: '-';
        unset($data['kategori_baru']);

        $barang->update($data);
        \App\Models\LogAktivitas::catat($r->user(), 'ubah_barang', 'barang', "Mengubah data barang {$barang->nama_barang}", $barang->id);

        return redirect()->route('admin.barang.index')->with('ok', "Data {$barang->nama_barang} diperbarui.");
    }

    /** Hapus hanya jika belum pernah dipinjam; kalau sudah, sarankan nonaktifkan agar riwayat tetap utuh. */
    public function destroy(Request $r, Barang $barang)
    {
        return DB::transaction(function () use ($r, $barang) {
            $locked = Barang::lockForUpdate()->findOrFail($barang->id);
            return $this->hapusBarang($r, $locked);
        });
    }

    private function hapusBarang(Request $r, Barang $barang)
    {
        if ($barang->detailPeminjaman()->exists() || $barang->peminjaman()->exists()) {
            return back()->withErrors(['aksi' => "{$barang->nama_barang} sudah punya riwayat peminjaman. Nonaktifkan lewat menu Ubah agar riwayat tetap tersimpan."]);
        }
        if ($barang->foto) {
            Storage::disk('public')->delete($barang->foto);
        }
        $nama = $barang->nama_barang;
        $barang->delete();
        \App\Models\LogAktivitas::catat($r->user(), 'hapus_barang', 'barang', "Menghapus barang {$nama}");

        return redirect()->route('admin.barang.index')->with('ok', "Barang {$nama} dihapus.");
    }

    public function stok(Request $r, Barang $barang)
    {
        $data = $r->validate([
            'arah' => 'required|in:tambah,kurang',
            'jumlah' => 'required|integer|min:1|max:100000',
            'keterangan' => 'nullable|string|max:200',
        ]);

        try {
            $this->service->sesuaikanStok($barang, $r->user(), $data['arah'] === 'tambah' ? $data['jumlah'] : -$data['jumlah'], $data['keterangan'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['aksi' => $e->getMessage()]);
        }

        return back()->with('ok', 'Stok diperbarui.');
    }
}
