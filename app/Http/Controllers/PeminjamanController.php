<?php

namespace App\Http\Controllers;

use App\Models\{Barang, Peminjaman};
use App\Services\PeminjamanService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
            ->orderByRaw("CASE WHEN status IN ('menunggu', 'pending') THEN 0 ELSE 1 END")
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
        if (!$r->has('items') && $r->has('barang_id')) {
            return $this->ajukanSatuBarang($r);
        }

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
        abort_if($peminjaman->barang_id !== null, 409, 'Gunakan menu pengembalian satu barang.');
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

    // Form satu barang memakai alur persetujuan sebelum serah terima.
    private function ajukanSatuBarang(Request $r)
    {
        $data = $r->validate([
            'barang_id' => 'required|integer|exists:barang,id',
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'tanggal_pinjam' => 'required|date_format:Y-m-d|after_or_equal:today',
            'tanggal_kembali' => 'required|date_format:Y-m-d|after_or_equal:tanggal_pinjam',
            'tujuan' => 'required|string|max:1000',
        ]);
        DB::transaction(function () use ($r, $data) {
            $item = Barang::aktif()->lockForUpdate()->findOrFail($data['barang_id']);
            if ($item->stok < $data['jumlah']) {
                throw ValidationException::withMessages(['jumlah' => 'Stok tidak cukup.']);
            }
            $p = $r->user()->peminjaman()->create($data + [
                'kode_peminjaman' => 'PJM-'.\Illuminate\Support\Str::uuid(),
                'keperluan' => $data['tujuan'],
                'tgl_pinjam' => $data['tanggal_pinjam'],
                'tgl_kembali' => $data['tanggal_kembali'],
                'status' => 'menunggu',
            ]);
            $p->details()->create(['barang_id' => $item->id, 'jumlah' => $data['jumlah']]);
        });

        return to_route('peminjaman.index')->with('ok', 'Pengajuan dikirim.');
    }

    public function putuskan(Request $r, Peminjaman $peminjaman)
    {
        $data = $r->validate([
            'keputusan' => 'required|in:disetujui,ditolak',
            'alasan_penolakan' => 'required_if:keputusan,ditolak|nullable|string|max:1000',
        ]);
        DB::transaction(function () use ($r, $data, $peminjaman) {
            $pinjam = Peminjaman::lockForUpdate()->findOrFail($peminjaman->id);
            if ($pinjam->status !== 'menunggu' || !$pinjam->barang_id) {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses atau berbeda alur.']);
            }
            $setuju = $data['keputusan'] === 'disetujui';
            if ($setuju) {
                if ($pinjam->tanggal_kembali < today()->toDateString()) {
                    throw ValidationException::withMessages(['tanggal' => 'Periode peminjaman sudah berakhir.']);
                }
                $changed = Barang::aktif()->whereKey($pinjam->barang_id)
                    ->where('stok', '>=', $pinjam->jumlah)->decrement('stok', $pinjam->jumlah);
                if (!$changed) {
                    throw ValidationException::withMessages(['stok' => 'Stok tidak cukup untuk persetujuan.']);
                }
            }
            $updated = Peminjaman::whereKey($pinjam->id)->where('status', 'menunggu')->update([
                'status' => $data['keputusan'], 'diproses_oleh' => $r->user()->id,
                'diproses_pada' => now(), 'alasan_penolakan' => $setuju ? null : $data['alasan_penolakan'],
            ]);
            if (!$updated) {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses.']);
            }
        }, 3);

        return back()->with('ok', 'Pengajuan '.$data['keputusan'].'.');
    }
}
