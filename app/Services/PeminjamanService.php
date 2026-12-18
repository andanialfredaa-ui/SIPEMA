<?php

namespace App\Services;

use App\Models\{Barang, LogAktivitas, Notifikasi, Peminjaman, RiwayatStatus, StokMutasi, User};
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seluruh aturan alur peminjaman ada di sini:
 * pending -> approved/rejected/dibatalkan -> dipinjam -> selesai
 * Setiap transisi: ubah status + riwayat_status + log_aktivitas + notifikasi (+ mutasi stok).
 */
class PeminjamanService
{
    public const BATAS_STOK_MENIPIS = 2;

    /** @param array{keperluan:string,tgl_pinjam:string,tgl_kembali:string,items:array<int,array{barang_id:int|string,jumlah:int|string}>} $data */
    public function ajukan(User $pegawai, array $data): Peminjaman
    {
        return DB::transaction(function () use ($pegawai, $data) {
            $barangs = Barang::whereIn('id', collect($data['items'])->pluck('barang_id'))->get()->keyBy('id');

            foreach ($data['items'] as $item) {
                $barang = $barangs->get((int) $item['barang_id']);
                if (!$barang || !$barang->is_active) {
                    throw new DomainException('Ada barang yang sudah tidak tersedia untuk dipinjam.');
                }
                if ((int) $item['jumlah'] > $barang->stok) {
                    throw new DomainException("Stok {$barang->nama_barang} hanya tersisa {$barang->stok} unit.");
                }
            }

            $p = Peminjaman::create([
                'kode_peminjaman' => 'TMP-'.Str::uuid(),
                'user_id' => $pegawai->id,
                'keperluan' => $data['keperluan'],
                'tgl_pinjam' => $data['tgl_pinjam'],
                'tgl_kembali' => $data['tgl_kembali'],
                'status' => 'pending',
            ]);
            $p->update(['kode_peminjaman' => sprintf('PJM-%s-%04d', now()->format('Y'), $p->id)]);

            foreach ($data['items'] as $item) {
                $p->details()->create(['barang_id' => (int) $item['barang_id'], 'jumlah' => (int) $item['jumlah']]);
            }

            $this->riwayat($p, $pegawai, null, 'pending', 'Pengajuan dibuat');
            LogAktivitas::catat($pegawai, 'ajukan', 'peminjaman', "Mengajukan peminjaman {$p->kode_peminjaman}", $p->id);
            Notifikasi::kirim(User::denganRole('manager')->get(), 'pengajuan_baru', 'Pengajuan baru menunggu persetujuan',
                "{$pegawai->name} mengajukan {$p->kode_peminjaman} ({$data['tgl_pinjam']} s/d {$data['tgl_kembali']}).", $p->id);

            return $p;
        });
    }

    public function setujui(Peminjaman $p, User $manager, ?string $catatan = null): Peminjaman
    {
        return DB::transaction(function () use ($p, $manager, $catatan) {
            $p = $this->kunci($p, ['pending']);
            $p->update(['status' => 'approved', 'manager_id' => $manager->id, 'approved_at' => now(), 'catatan_manager' => $catatan]);

            $this->riwayat($p, $manager, 'pending', 'approved', $catatan ?: 'Disetujui manager');
            LogAktivitas::catat($manager, 'approve', 'peminjaman', "Menyetujui {$p->kode_peminjaman}", $p->id);
            Notifikasi::kirim($p->pemohon, 'disetujui', 'Pengajuan disetujui',
                "{$p->kode_peminjaman} disetujui. Tunggu penyerahan barang oleh Admin Sarpras.", $p->id);
            Notifikasi::kirim(User::denganRole('admin')->get(), 'siap_diambil', 'Siapkan barang untuk diserahkan',
                "{$p->kode_peminjaman} milik {$p->pemohon->name} sudah disetujui, siapkan barangnya.", $p->id);

            return $p;
        });
    }

    public function tolak(Peminjaman $p, User $manager, string $alasan): Peminjaman
    {
        return DB::transaction(function () use ($p, $manager, $alasan) {
            $p = $this->kunci($p, ['pending']);
            $p->update(['status' => 'rejected', 'manager_id' => $manager->id, 'approved_at' => now(), 'catatan_manager' => $alasan]);

            $this->riwayat($p, $manager, 'pending', 'rejected', $alasan);
            LogAktivitas::catat($manager, 'reject', 'peminjaman', "Menolak {$p->kode_peminjaman}", $p->id);
            Notifikasi::kirim($p->pemohon, 'ditolak', 'Pengajuan ditolak', "{$p->kode_peminjaman} ditolak: {$alasan}", $p->id);

            return $p;
        });
    }

    public function batalkan(Peminjaman $p, User $pegawai): Peminjaman
    {
        return DB::transaction(function () use ($p, $pegawai) {
            $p = $this->kunci($p, ['pending']);
            $p->update(['status' => 'dibatalkan']);

            $this->riwayat($p, $pegawai, 'pending', 'dibatalkan', 'Dibatalkan oleh pemohon');
            LogAktivitas::catat($pegawai, 'batal', 'peminjaman', "Membatalkan {$p->kode_peminjaman}", $p->id);
            Notifikasi::kirim(User::denganRole('manager')->get(), 'dibatalkan', 'Pengajuan dibatalkan',
                "{$pegawai->name} membatalkan {$p->kode_peminjaman}.", $p->id);

            return $p;
        });
    }

    /** Admin menyerahkan barang fisik: stok tersedia berkurang. */
    public function serahkan(Peminjaman $p, User $admin): Peminjaman
    {
        return DB::transaction(function () use ($p, $admin) {
            $p = $this->kunci($p, ['approved']);
            $menipis = [];

            foreach ($p->details()->orderBy('barang_id')->get() as $d) {
                $barang = Barang::whereKey($d->barang_id)->lockForUpdate()->first();
                if ($barang->stok < $d->jumlah) {
                    throw new DomainException("Stok {$barang->nama_barang} tidak cukup (tersisa {$barang->stok}, diminta {$d->jumlah}).");
                }
                $sebelum = $barang->stok;
                $barang->decrement('stok', $d->jumlah);
                $this->mutasi($barang, $admin, $p, 'dipinjam', $d->jumlah, $sebelum, $sebelum - $d->jumlah, "Dipinjam {$p->kode_peminjaman}");
                if ($sebelum - $d->jumlah <= self::BATAS_STOK_MENIPIS) {
                    $menipis[] = "{$barang->nama_barang} (sisa ".($sebelum - $d->jumlah).')';
                }
            }

            $p->update(['status' => 'dipinjam', 'admin_id' => $admin->id, 'diserahkan_at' => now()]);

            $this->riwayat($p, $admin, 'approved', 'dipinjam', 'Barang diserahkan ke pemohon');
            LogAktivitas::catat($admin, 'serahkan', 'peminjaman', "Menyerahkan barang {$p->kode_peminjaman}", $p->id);
            Notifikasi::kirim($p->pemohon, 'diserahkan', 'Barang sudah diserahkan',
                "Barang {$p->kode_peminjaman} sudah diserahkan. Kembalikan paling lambat {$p->tgl_kembali->translatedFormat('d M Y')}.", $p->id);
            if ($menipis) {
                Notifikasi::kirim(User::denganRole('admin')->get(), 'stok_menipis', 'Stok menipis', 'Stok rendah: '.implode(', ', $menipis).'.', $p->id);
            }

            return $p;
        });
    }

    /**
     * Admin menerima barang kembali.
     * baik/rusak => unit kembali ke stok tersedia; hilang => unit dikeluarkan dari stok_total.
     *
     * @param array<int,string> $kondisi detail_id => baik|rusak|hilang
     */
    public function kembalikan(Peminjaman $p, User $admin, array $kondisi, ?string $catatan = null): Peminjaman
    {
        return DB::transaction(function () use ($p, $admin, $kondisi, $catatan) {
            $p = $this->kunci($p, ['dipinjam']);
            $ringkas = [];

            foreach ($p->details()->orderBy('barang_id')->get() as $d) {
                $k = $kondisi[$d->id] ?? null;
                if (!in_array($k, ['baik', 'rusak', 'hilang'], true)) {
                    throw new DomainException('Kondisi kembali setiap barang wajib diisi.');
                }
                $barang = Barang::whereKey($d->barang_id)->lockForUpdate()->first();
                $sebelum = $barang->stok;

                if ($k === 'hilang') {
                    $barang->update(['stok_total' => max(0, $barang->stok_total - $d->jumlah)]);
                    $this->mutasi($barang, $admin, $p, 'hilang', $d->jumlah, $sebelum, $sebelum, "Hilang pada {$p->kode_peminjaman}");
                } else {
                    $barang->increment('stok', $d->jumlah);
                    $this->mutasi($barang, $admin, $p, 'dikembalikan', $d->jumlah, $sebelum, $sebelum + $d->jumlah,
                        "Kembali {$p->kode_peminjaman} (kondisi: {$k})");
                }
                $d->update(['kondisi_kembali' => $k]);
                if ($k !== 'baik') {
                    $ringkas[] = "{$barang->nama_barang}: {$k}";
                }
            }

            $p->update(['status' => 'selesai', 'dikembalikan_at' => now(), 'catatan_admin' => $catatan]);

            $this->riwayat($p, $admin, 'dipinjam', 'selesai', $catatan ?: 'Barang dikembalikan');
            LogAktivitas::catat($admin, 'kembali', 'peminjaman', "Menerima pengembalian {$p->kode_peminjaman}", $p->id);
            Notifikasi::kirim($p->pemohon, 'selesai', 'Peminjaman selesai',
                "Pengembalian {$p->kode_peminjaman} sudah dicatat.".($ringkas ? ' Catatan: '.implode(', ', $ringkas).'.' : ''), $p->id);

            return $p;
        });
    }

    // ---------------------------------------------------------------- helper

    /** Ambil ulang baris peminjaman (dengan lock) dan pastikan statusnya sesuai. */
    private function kunci(Peminjaman $p, array $statusBoleh): Peminjaman
    {
        $p = Peminjaman::whereKey($p->id)->lockForUpdate()->firstOrFail();
        if (!in_array($p->status, $statusBoleh, true)) {
            throw new DomainException("Peminjaman {$p->kode_peminjaman} berstatus \"{$p->status_label}\" dan tidak bisa diproses untuk aksi ini.");
        }

        return $p;
    }

    private function riwayat(Peminjaman $p, User $user, ?string $lama, string $baru, ?string $catatan): void
    {
        RiwayatStatus::create(['peminjaman_id' => $p->id, 'user_id' => $user->id, 'status_lama' => $lama,
            'status_baru' => $baru, 'catatan' => $catatan ? Str::limit($catatan, 250, '') : null]);
    }

    private function mutasi(Barang $b, User $u, ?Peminjaman $p, string $jenis, int $jumlah, int $sebelum, int $sesudah, ?string $ket): void
    {
        StokMutasi::create(['barang_id' => $b->id, 'user_id' => $u->id, 'peminjaman_id' => $p?->id, 'jenis' => $jenis,
            'jumlah' => $jumlah, 'stok_sebelum' => $sebelum, 'stok_sesudah' => $sesudah, 'keterangan' => $ket]);
    }
}
