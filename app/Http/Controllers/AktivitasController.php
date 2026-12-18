<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Http\Request;

/** Halaman 7 (bagian pusat aktivitas): admin melihat semua, role lain hanya aktivitas miliknya. */
class AktivitasController extends Controller
{
    public function index(Request $r)
    {
        $user = $r->user();
        $list = LogAktivitas::with('user')
            ->when(!$user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($r->filled('modul'), fn ($q) => $q->where('modul', $r->input('modul')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('aktivitas.index', ['list' => $list, 'semua' => $user->isAdmin()]);
    }
}
