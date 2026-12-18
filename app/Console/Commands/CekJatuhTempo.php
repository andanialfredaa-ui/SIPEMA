<?php

namespace App\Console\Commands;

use App\Models\{Notifikasi, Peminjaman, User};
use Illuminate\Console\Command;

class CekJatuhTempo extends Command
{
    protected $signature = 'sipema:cek-jatuh-tempo';
    protected $description = 'Kirim notifikasi untuk peminjaman yang jatuh tempo hari ini/besok atau sudah terlambat (maks. 1x per hari per peminjaman).';

    public function handle(): int
    {
        $jumlah = 0;
        $admins = User::denganRole('admin')->get();

        Peminjaman::with('pemohon')->where('status', 'dipinjam')->whereDate('tgl_kembali', '<=', today()->addDay())->get()
            ->each(function (Peminjaman $p) use ($admins, &$jumlah) {
                $telat = $p->tgl_kembali->lt(today());
                $tipe = $telat ? 'terlambat' : 'jatuh_tempo';

                $sudah = Notifikasi::where('peminjaman_id', $p->id)->where('tipe', $tipe)->whereDate('created_at', today())->exists();
                if ($sudah) {
                    return;
                }

                $tgl = $p->tgl_kembali->translatedFormat('d M Y');
                if ($telat) {
                    Notifikasi::kirim($p->pemohon, $tipe, 'Peminjaman terlambat', "{$p->kode_peminjaman} seharusnya kembali {$tgl}. Segera kembalikan.", $p->id);
                    Notifikasi::kirim($admins, $tipe, 'Peminjaman terlambat', "{$p->kode_peminjaman} ({$p->pemohon->name}) melewati batas {$tgl}.", $p->id);
                } else {
                    Notifikasi::kirim($p->pemohon, $tipe, 'Peminjaman hampir jatuh tempo', "{$p->kode_peminjaman} harus kembali {$tgl}.", $p->id);
                }
                $jumlah++;
            });

        $this->info("Notifikasi jatuh tempo terkirim untuk {$jumlah} peminjaman.");

        return self::SUCCESS;
    }
}
