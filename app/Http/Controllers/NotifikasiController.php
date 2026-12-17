<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;

/** Halaman 7 (bagian notifikasi). */
class NotifikasiController extends Controller
{
    public function index(Request $r)
    {
        $list = Notifikasi::with('peminjaman')->where('user_id', $r->user()->id)
            ->when($r->input('tampil') === 'belum', fn ($q) => $q->where('is_read', false))
            ->latest('id')->paginate(15)->withQueryString();

        return view('notifikasi.index', ['list' => $list]);
    }

    /** Tandai dibaca lalu buka peminjaman terkait. */
    public function buka(Request $r, Notifikasi $notifikasi)
    {
        abort_unless($notifikasi->user_id === $r->user()->id, 403);
        $notifikasi->update(['is_read' => true]);

        return $notifikasi->peminjaman_id ? redirect()->route('peminjaman.show', $notifikasi->peminjaman_id) : redirect()->route('notifikasi.index');
    }

    public function bacaSemua(Request $r)
    {
        Notifikasi::where('user_id', $r->user()->id)->where('is_read', false)->update(['is_read' => true]);

        return back()->with('ok', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
