<?php
<<<<<<< HEAD

namespace Database\Seeders;

use App\Models\{Barang, Kategori, Peminjaman, Role, User};
use App\Services\PeminjamanService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun (kata sandi semua: Sipema123!)
        $akun = [
            ['admin', 'Hendra Wijaya', 'admin.sarpras', 'Sarana & Prasarana'],
            ['manager', 'Budi Santoso', 'budi.manager', 'Operasional'],
            ['pegawai', 'Rian Hidayat', 'rian.pegawai', 'Keuangan'],
            ['pegawai', 'Sari Dewi', 'sari.pegawai', 'Pemasaran'],
            ['pegawai', 'Agus Pratama', 'agus.pegawai', 'Teknologi Informasi'],
        ];
        foreach ($akun as [$role, $nama, $email, $divisi]) {
            $r = Role::firstOrCreate(['nama' => $role]);
            User::firstOrCreate(['email' => $email.'@sipema.ac.id'], ['name' => $nama, 'password' => 'Sipema123!', 'role_id' => $r->id, 'divisi' => $divisi]);
        }

        // Barang: [kategori, kode, nama, stok, lokasi]
        $barang = [
            ['Laptop & PC', 'AST-LTP-001', 'MacBook Pro M2 14', 15, 'Gudang IT'],
            ['Laptop & PC', 'AST-LTP-002', 'Asus ZenBook 14 OLED', 8, 'Gudang IT'],
            ['AV & Multimedia', 'AST-PRJ-012', 'Epson Projector EB-E01', 4, 'Gudang IT'],
            ['Display & Monitor', 'AST-MON-103', 'Dell UltraSharp 27', 15, 'Gudang IT'],
            ['AV & Multimedia', 'AST-CAM-021', 'Sony Alpha A6400 Kamera', 3, 'Lemari Multimedia'],
            ['AV & Multimedia', 'AST-SPK-030', 'Speaker Portable JBL PartyBox', 2, 'Lemari Multimedia'],
            ['Jaringan', 'AST-NET-007', 'Router TP-Link Archer AX55', 6, 'Gudang IT'],
            ['Alat Presentasi', 'AST-PRS-004', 'Laser Pointer Logitech R500', 10, 'Lemari Ruang Rapat'],
            ['Furnitur', 'AST-FUR-015', 'Whiteboard Portable 120x90', 5, 'Gudang Umum'],
            ['Furnitur', 'AST-FUR-016', 'Kursi Lipat Rapat', 40, 'Gudang Umum'],
        ];
        foreach ($barang as [$cat, $kode, $nama, $stok, $lokasi]) {
            $c = Kategori::firstOrCreate(['nama_kategori' => $cat]);
            Barang::firstOrCreate(['kode_aset' => $kode], [
                'nama_barang' => $nama, 'kategori_id' => $c->id, 'stok' => $stok, 'stok_total' => $stok,
                'kondisi_fisik' => 'Grade A', 'lokasi_penyimpanan' => $lokasi, 'spesifikasi' => 'Inventaris kantor',
                'created_by' => User::where('email', 'admin.sarpras@sipema.ac.id')->value('id'),
            ]);
        }

        $this->demoPeminjaman();
    }

    /** Contoh transaksi di tiap status agar semua halaman langsung terisi saat demo. */
    private function demoPeminjaman(): void
    {
        if (Peminjaman::exists()) {
            return;
        }
        $svc = app(PeminjamanService::class);
        $admin = User::where('email', 'admin.sarpras@sipema.ac.id')->first();
        $mgr = User::where('email', 'budi.manager@sipema.ac.id')->first();
        [$rian, $sari, $agus] = [
            User::where('email', 'rian.pegawai@sipema.ac.id')->first(),
            User::where('email', 'sari.pegawai@sipema.ac.id')->first(),
            User::where('email', 'agus.pegawai@sipema.ac.id')->first(),
        ];
        $id = fn (string $kode) => Barang::where('kode_aset', $kode)->value('id');
        $buat = fn (User $u, string $perlu, $pinjam, $kembali, array $items) => $svc->ajukan($u, [
            'keperluan' => $perlu, 'tgl_pinjam' => $pinjam->toDateString(), 'tgl_kembali' => $kembali->toDateString(),
            'items' => collect($items)->map(fn ($j, $k) => ['barang_id' => $id($k), 'jumlah' => $j])->values()->all(),
        ]);

        // selesai
        $a = $buat($rian, 'Pelatihan staf keuangan', today()->subDays(14), today()->subDays(10), ['AST-LTP-002' => 2, 'AST-PRS-004' => 1]);
        $svc->setujui($a, $mgr, 'Silakan.');
        $svc->serahkan($a, $admin);
        $svc->kembalikan($a, $admin, $a->details->pluck('id')->mapWithKeys(fn ($i) => [$i => 'baik'])->all(), 'Lengkap dan baik.');

        // dipinjam, terlambat
        $b = $buat($sari, 'Dokumentasi acara kantor', today()->subDays(6), today()->subDays(1), ['AST-CAM-021' => 2]);
        $svc->setujui($b, $mgr);
        $svc->serahkan($b, $admin);

        // dipinjam, masih aman
        $c = $buat($agus, 'Rapat vendor di lokasi klien', today()->subDay(), today()->addDays(3), ['AST-PRJ-012' => 1, 'AST-LTP-001' => 1]);
        $svc->setujui($c, $mgr, 'Setuju, jaga baik-baik.');
        $svc->serahkan($c, $admin);

        // disetujui, menunggu penyerahan
        $d = $buat($rian, 'Workshop pemasaran', today()->addDay(), today()->addDays(2), ['AST-SPK-030' => 1, 'AST-FUR-015' => 2]);
        $svc->setujui($d, $mgr);

        // ditolak
        $e = $buat($sari, 'Dipakai di acara pribadi', today()->addDays(2), today()->addDays(5), ['AST-CAM-021' => 1]);
        $svc->tolak($e, $mgr, 'Aset kantor tidak boleh dipakai untuk keperluan pribadi.');

        // menunggu persetujuan (2 pengajuan)
        $buat($agus, 'Pelatihan jaringan untuk magang', today()->addDays(3), today()->addDays(6), ['AST-NET-007' => 2, 'AST-LTP-002' => 3]);
        $buat($rian, 'Rapat evaluasi triwulan', today()->addDays(2), today()->addDays(2), ['AST-MON-103' => 2]);
    }
}
=======
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\{Role,User,Kategori,Barang};
class DatabaseSeeder extends Seeder {public function run():void {
 foreach([['admin','Hendra Wijaya','admin.sarpras'],['manager','Budi Santoso','budi.manager'],['pegawai','Rian Hidayat','rian.pegawai']] as [$role,$name,$email]){$r=Role::firstOrCreate(['nama'=>$role]);User::firstOrCreate(['email'=>$email.'@sipema.ac.id'],['name'=>$name,'password'=>'Sipema123!','role_id'=>$r->id]);}
 foreach([['Laptop & PC','AST-LTP-001','MacBook Pro M2 14',15],['Laptop & PC','AST-LTP-002','Asus ZenBook 14 OLED',8],['AV & Multimedia','AST-PRJ-012','Epson Projector EB-E01',4],['Display & Monitor','AST-MON-103','Dell UltraSharp 27',15]] as [$cat,$code,$name,$stock]){$c=Kategori::firstOrCreate(['nama_kategori'=>$cat]);Barang::firstOrCreate(['kode_aset'=>$code],['nama_barang'=>$name,'kategori_id'=>$c->id,'stok'=>$stock,'kondisi_fisik'=>'Grade A','lokasi_penyimpanan'=>'Gudang IT','spesifikasi'=>'Inventaris kantor']);}
}}
>>>>>>> origin/main
