<?php

namespace App\Http\Controllers;

use App\Models\{Barang, Peminjaman};
use App\Services\PeminjamanService;
use DomainException;
use Illuminate\Http\Request;

class PeminjamanController extends Controller
{
    public function __construct(private PeminjamanService $service) {}

    /** Daftar peminjaman: pegawai hanya miliknya, manager/admin semua. */
    public function index(Request $r)
    {
        $user = $r->user();
        $list = Peminjaman::with(['pemohon', 'details.barang'])
            ->when($user->isPegawai(), fn ($q) => $q->where('user_id', $user->id))
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->input('status')))
            ->when($r->filled('q') && !$user->isPegawai(), fn ($q) => $q->where(fn ($w) => $w
                ->where('kode_peminjaman', 'like', '%'.$r->input('q').'%')
                ->orWhereHas('pemohon', fn ($u) => $u->where('name', 'like', '%'.$r->input('q').'%'))))
            ->latest('id')->paginate(10)->withQueryString();

        return view('peminjaman.index', ['list' => $list, 'statuses' => Peminjaman::STATUS]);
    }

    /** Halaman 1 (bagian form): form pengajuan peminjaman multi-barang. */
    public function create(Request $r)
    {
        $barangs = Barang::aktif()->where('stok', '>', 0)->orderBy('nama_barang')->get(['id', 'kode_aset', 'nama_barang', 'stok']);

        return view('peminjaman.create', ['barangs' => $barangs, 'preselect' => (int) $r->query('barang')]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'keperluan' => 'required|string|max:1000',
            'tgl_pinjam' => 'required|date|after_or_equal:today',
            'tgl_kembali' => 'required|date|after_or_equal:tgl_pinjam',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|integer|distinct|exists:barang,id',
            'items.*.jumlah' => 'required|integer|min:1',
        ], [
            'items.required' => 'Pilih minimal satu barang.',
            'items.*.barang_id.distinct' => 'Barang yang sama tidak boleh dipilih dua kali.',
            'tgl_pinjam.after_or_equal' => 'Tanggal pinjam tidak boleh sebelum hari ini.',
            'tgl_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
        ]);

        try {
            $p = $this->service->ajukan($r->user(), $data);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        return redirect()->route('peminjaman.show', $p)->with('ok', "Pengajuan {$p->kode_peminjaman} terkirim dan menunggu persetujuan manager.");
    }

    /** Halaman 5: detail peminjaman + tracking timeline + aksi sesuai role. */
    public function show(Request $r, Peminjaman $peminjaman)
    {
        $this->pastikanBolehLihat($r, $peminjaman);
        $peminjaman->load(['pemohon', 'manager', 'admin', 'details.barang.kategori', 'riwayat.user']);

        return view('peminjaman.show', ['p' => $peminjaman]);
    }

    public function batal(Request $r, Peminjaman $peminjaman)
    {
        abort_unless($peminjaman->user_id === $r->user()->id, 403);

        return $this->jalankan(fn () => $this->service->batalkan($peminjaman, $r->user()), $peminjaman, 'Pengajuan dibatalkan.');
    }

    public function serahkan(Request $r, Peminjaman $peminjaman)
    {
        return $this->jalankan(fn () => $this->service->serahkan($peminjaman, $r->user()), $peminjaman,
            "{$peminjaman->kode_peminjaman} tercatat sudah diserahkan. Stok berkurang.", $this->tujuan($r));
    }

    public function kembali(Request $r, Peminjaman $peminjaman)
    {
        $data = $r->validate([
            'kondisi' => 'required|array',
            'kondisi.*' => 'required|in:baik,rusak,hilang',
            'catatan_admin' => 'nullable|string|max:500',
        ], ['kondisi.*.required' => 'Kondisi kembali setiap barang wajib dipilih.']);

        return $this->jalankan(fn () => $this->service->kembalikan($peminjaman, $r->user(), $data['kondisi'], $data['catatan_admin'] ?? null),
            $peminjaman, "Pengembalian {$peminjaman->kode_peminjaman} dicatat. Stok diperbarui.", $this->tujuan($r));
    }

    /** Halaman asal aksi: daftar transaksi admin atau halaman detail (default). */
    private function tujuan(Request $r): ?string
    {
        return ['serah-terima' => route('transaksi.serah-terima'), 'pengembalian' => route('transaksi.pengembalian')][$r->input('dari')] ?? null;
    }

    private function jalankan(callable $aksi, Peminjaman $p, string $pesanOk, ?string $kembaliKe = null)
    {
        $url = $kembaliKe ?? route('peminjaman.show', $p);
        try {
            $aksi();
        } catch (DomainException $e) {
            return redirect($url)->withErrors(['aksi' => $e->getMessage()]);
        }

        return redirect($url)->with('ok', $pesanOk);
    }

    private function pastikanBolehLihat(Request $r, Peminjaman $p): void
    {
        $u = $r->user();
        abort_unless($u->isAdmin() || $u->isManager() || $p->user_id === $u->id, 403);
    }
}
