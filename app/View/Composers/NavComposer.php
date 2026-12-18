<?php

namespace App\View\Composers;

use App\Models\Peminjaman;
use Illuminate\View\View;

/** Data navigasi layout: role aktif dan angka badge. Dipasang di AppServiceProvider. */
class NavComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();
        $role = $user && $user->status_akun === 'aktif' ? $user->role?->nama : null;

        $view->with([
            'navRole' => $role,
            // Manager: pengajuan menunggu keputusan
            'navMenunggu' => $role === 'manager' ? Peminjaman::where('status', 'menunggu')->count() : 0,
            // Admin: antrian serah terima dan barang yang terlambat kembali
            'navSerah' => $role === 'admin' ? Peminjaman::where('status', 'disetujui')->count() : 0,
            'navTerlambat' => $role === 'admin'
                ? Peminjaman::where('status', 'dipinjam')->where('tanggal_kembali', '<', today()->toDateString())->count() : 0,
        ]);
    }
}
