<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Services\PeminjamanService;
use DomainException;
use Illuminate\Http\Request;

/** Halaman 2: panel approval manager. */
class ApprovalController extends Controller
{
    public function __construct(private PeminjamanService $service) {}

    public function index()
    {
        return view('approval.index', [
            'pending' => Peminjaman::with(['pemohon', 'details.barang'])->where('status', 'pending')->oldest()->get(),
            'diproses' => Peminjaman::with(['pemohon', 'details.barang'])->whereIn('status', ['approved', 'rejected'])
                ->where('manager_id', auth()->id())->latest('approved_at')->limit(8)->get(),
        ]);
    }

    public function setujui(Request $r, Peminjaman $peminjaman)
    {
        $data = $r->validate(['catatan_manager' => 'nullable|string|max:500']);

        return $this->jalankan(fn () => $this->service->setujui($peminjaman, $r->user(), $data['catatan_manager'] ?? null), "{$peminjaman->kode_peminjaman} disetujui.");
    }

    public function tolak(Request $r, Peminjaman $peminjaman)
    {
        $data = $r->validate(['catatan_manager' => 'required|string|min:5|max:500'],
            ['catatan_manager.required' => 'Alasan penolakan wajib diisi.', 'catatan_manager.min' => 'Alasan penolakan minimal 5 karakter.']);

        return $this->jalankan(fn () => $this->service->tolak($peminjaman, $r->user(), $data['catatan_manager']), "{$peminjaman->kode_peminjaman} ditolak.");
    }

    private function jalankan(callable $aksi, string $pesanOk)
    {
        try {
            $aksi();
        } catch (DomainException $e) {
            return back()->withErrors(['aksi' => $e->getMessage()]);
        }

        return back()->with('ok', $pesanOk);
    }
}
