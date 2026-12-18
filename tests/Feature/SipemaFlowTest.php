<?php

namespace Tests\Feature;

use App\Models\{Barang, Notifikasi, Peminjaman, StokMutasi, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SipemaFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $manager;
    private User $pegawai;
    private Barang $laptop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        Peminjaman::query()->delete(); // mulai bersih dari data demo transaksi
        Notifikasi::query()->delete();
        $this->admin = User::where('email', 'admin.sarpras@sipema.ac.id')->first();
        $this->manager = User::where('email', 'budi.manager@sipema.ac.id')->first();
        $this->pegawai = User::where('email', 'rian.pegawai@sipema.ac.id')->first();
        $this->laptop = Barang::where('kode_aset', 'AST-LTP-001')->first();
        $this->laptop->update(['stok' => 5, 'stok_total' => 5]);
    }

    private function ajukan(int $jumlah = 2, ?User $oleh = null): Peminjaman
    {
        $this->actingAs($oleh ?? $this->pegawai)->post('/peminjaman', [
            'keperluan' => 'Presentasi klien',
            'tgl_pinjam' => today()->toDateString(), 'tgl_kembali' => today()->addDays(2)->toDateString(),
            'items' => [['barang_id' => $this->laptop->id, 'jumlah' => $jumlah]],
        ])->assertSessionHasNoErrors();

        return Peminjaman::latest('id')->firstOrFail();
    }

    public function test_halaman_publik_dan_login_memuat(): void
    {
        $this->get('/')->assertOk()->assertSee('MacBook Pro M2 14');
        $this->get('/login')->assertOk();
        $this->get('/barang/'.$this->laptop->id)->assertOk()->assertSee('Masuk');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_mencatat_log_dan_last_login(): void
    {
        $this->post('/login', ['email' => $this->pegawai->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $this->pegawai->email, 'password' => 'Sipema123!'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->pegawai);
        $this->assertNotNull($this->pegawai->fresh()->last_login_at);
        $this->assertDatabaseHas('log_aktivitas', ['user_id' => $this->pegawai->id, 'aksi' => 'login']);
    }

    public function test_alur_lengkap_ajukan_setujui_serahkan_kembali(): void
    {
        $p = $this->ajukan(2);
        $this->assertSame('pending', $p->status);
        $this->assertMatchesRegularExpression('/^PJM-\d{4}-\d{4}$/', $p->kode_peminjaman);
        $this->assertSame(5, $this->laptop->fresh()->stok, 'stok belum berkurang saat pengajuan');
        $this->assertSame(1, Notifikasi::where('user_id', $this->manager->id)->where('tipe', 'pengajuan_baru')->count());

        $this->actingAs($this->manager)->post("/peminjaman/{$p->id}/setujui", ['catatan_manager' => 'ok'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $p->fresh()->status);
        $this->assertSame(1, Notifikasi::where('user_id', $this->pegawai->id)->where('tipe', 'disetujui')->count());
        $this->assertSame(1, Notifikasi::where('user_id', $this->admin->id)->where('tipe', 'siap_diambil')->count());

        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/serahkan")->assertSessionHasNoErrors();
        $this->assertSame('dipinjam', $p->fresh()->status);
        $this->assertSame(3, $this->laptop->fresh()->stok);
        $this->assertDatabaseHas('stok_mutasi', ['barang_id' => $this->laptop->id, 'jenis' => 'dipinjam', 'stok_sebelum' => 5, 'stok_sesudah' => 3]);

        $detail = $p->details()->first();
        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/kembali", ['kondisi' => [$detail->id => 'baik'], 'catatan_admin' => 'aman'])->assertSessionHasNoErrors();
        $this->assertSame('selesai', $p->fresh()->status);
        $this->assertSame(5, $this->laptop->fresh()->stok);
        $this->assertSame(5, $this->laptop->fresh()->stok_total);
        $this->assertSame(['pending', 'approved', 'dipinjam', 'selesai'], $p->riwayat()->pluck('status_baru')->all());

        foreach (["/peminjaman/{$p->id}", '/peminjaman', '/dashboard', '/notifikasi', '/aktivitas', '/barang/'.$this->laptop->id] as $url) {
            $this->actingAs($this->pegawai)->get($url)->assertOk();
        }
    }

    public function test_tolak_wajib_alasan_dan_notifikasi_ke_pegawai(): void
    {
        $p = $this->ajukan();
        $this->actingAs($this->manager)->post("/peminjaman/{$p->id}/tolak", ['catatan_manager' => ''])->assertSessionHasErrors('catatan_manager');
        $this->assertSame('pending', $p->fresh()->status);

        $this->actingAs($this->manager)->post("/peminjaman/{$p->id}/tolak", ['catatan_manager' => 'Stok dipakai kegiatan lain'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $p->fresh()->status);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $this->pegawai->id, 'tipe' => 'ditolak']);
        $this->actingAs($this->pegawai)->get("/peminjaman/{$p->id}")->assertOk()->assertSee('Stok dipakai kegiatan lain');
    }

    public function test_pegawai_bisa_batal_hanya_saat_pending(): void
    {
        $p = $this->ajukan();
        $this->actingAs($this->pegawai)->post("/peminjaman/{$p->id}/batal")->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $p->fresh()->status);

        $p2 = $this->ajukan();
        $this->actingAs($this->manager)->post("/peminjaman/{$p2->id}/setujui");
        $this->actingAs($this->pegawai)->post("/peminjaman/{$p2->id}/batal")->assertSessionHasErrors('aksi');
        $this->assertSame('approved', $p2->fresh()->status);
    }

    public function test_validasi_stok_tanggal_dan_duplikat(): void
    {
        $base = ['keperluan' => 'x', 'tgl_pinjam' => today()->toDateString(), 'tgl_kembali' => today()->toDateString()];
        $this->actingAs($this->pegawai)->post('/peminjaman', $base + ['items' => [['barang_id' => $this->laptop->id, 'jumlah' => 99]]])->assertSessionHasErrors('items');
        $this->actingAs($this->pegawai)->post('/peminjaman', array_merge($base, ['tgl_kembali' => today()->subDay()->toDateString(), 'items' => [['barang_id' => $this->laptop->id, 'jumlah' => 1]]]))->assertSessionHasErrors('tgl_kembali');
        $this->actingAs($this->pegawai)->post('/peminjaman', $base + ['items' => [['barang_id' => $this->laptop->id, 'jumlah' => 1], ['barang_id' => $this->laptop->id, 'jumlah' => 1]]])->assertSessionHasErrors('items.1.barang_id');
        $this->actingAs($this->pegawai)->post('/peminjaman', $base)->assertSessionHasErrors('items');
        $this->assertSame(0, Peminjaman::count());
    }

    public function test_serahkan_gagal_bila_stok_sudah_habis_dan_tidak_mengubah_apa_pun(): void
    {
        $p = $this->ajukan(4);
        $this->actingAs($this->manager)->post("/peminjaman/{$p->id}/setujui");
        $this->laptop->update(['stok' => 1]); // stok terpakai pihak lain setelah approval

        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/serahkan")->assertSessionHasErrors('aksi');
        $this->assertSame('approved', $p->fresh()->status);
        $this->assertSame(1, $this->laptop->fresh()->stok);
    }

    public function test_barang_hilang_mengurangi_total_aset(): void
    {
        $p = $this->ajukan(2);
        $this->actingAs($this->manager)->post("/peminjaman/{$p->id}/setujui");
        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/serahkan");
        $detail = $p->details()->first();
        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/kembali", ['kondisi' => [$detail->id => 'hilang']])->assertSessionHasNoErrors();

        $b = $this->laptop->fresh();
        $this->assertSame(3, $b->stok);
        $this->assertSame(3, $b->stok_total);
        $this->assertSame(0, $b->sedang_keluar);
        $this->assertDatabaseHas('stok_mutasi', ['barang_id' => $b->id, 'jenis' => 'hilang', 'jumlah' => 2]);
    }

    public function test_otorisasi_role(): void
    {
        $p = $this->ajukan();
        $lain = User::where('email', 'sari.pegawai@sipema.ac.id')->first();

        // pegawai tidak boleh masuk area manager/admin
        $this->actingAs($this->pegawai)->get('/manager/approval')->assertForbidden();
        $this->actingAs($this->pegawai)->get('/admin/barang')->assertForbidden();
        $this->actingAs($this->pegawai)->post("/peminjaman/{$p->id}/setujui")->assertForbidden();
        $this->actingAs($this->pegawai)->post("/peminjaman/{$p->id}/serahkan")->assertForbidden();
        // pegawai lain tak boleh melihat / membatalkan milik orang
        $this->actingAs($lain)->get("/peminjaman/{$p->id}")->assertForbidden();
        $this->actingAs($lain)->post("/peminjaman/{$p->id}/batal")->assertForbidden();
        // manager tidak boleh mengelola barang / menyerahkan / mengajukan
        $this->actingAs($this->manager)->get('/admin/barang')->assertForbidden();
        $this->actingAs($this->manager)->post("/peminjaman/{$p->id}/serahkan")->assertForbidden();
        $this->actingAs($this->manager)->get('/peminjaman/buat')->assertForbidden();
        // admin tidak boleh menyetujui
        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/setujui")->assertForbidden();
        // notifikasi milik orang lain
        $n = Notifikasi::where('user_id', $this->manager->id)->first();
        $this->actingAs($this->pegawai)->get("/notifikasi/{$n->id}/buka")->assertForbidden();
        $this->assertFalse($n->fresh()->is_read);
    }

    public function test_master_barang_crud_dan_stok(): void
    {
        $this->actingAs($this->admin)->get('/admin/barang')->assertOk();
        $this->actingAs($this->admin)->get('/admin/barang/create')->assertOk();

        $this->actingAs($this->admin)->post('/admin/barang', [
            'kode_aset' => 'AST-TST-001', 'nama_barang' => 'Mic Wireless', 'kategori_baru' => 'Audio',
            'stok' => 4, 'kondisi_fisik' => 'Grade A', 'lokasi_penyimpanan' => 'Lemari AV', 'spesifikasi' => '2 channel',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $b = Barang::where('kode_aset', 'AST-TST-001')->firstOrFail();
        $this->assertSame([4, 4], [$b->stok, $b->stok_total]);
        $this->assertSame('Audio', $b->kategori->nama_kategori);
        $this->assertDatabaseHas('stok_mutasi', ['barang_id' => $b->id, 'jenis' => 'barang_baru', 'stok_sesudah' => 4]);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'tambah_barang', 'referensi_id' => $b->id]);

        // kode duplikat ditolak
        $this->actingAs($this->admin)->post('/admin/barang', ['kode_aset' => 'AST-TST-001', 'nama_barang' => 'x', 'kategori_id' => $b->kategori_id,
            'stok' => 1, 'kondisi_fisik' => 'Grade A', 'lokasi_penyimpanan' => 'x'])->assertSessionHasErrors('kode_aset');

        // penyesuaian stok
        $this->actingAs($this->admin)->post("/admin/barang/{$b->id}/stok", ['arah' => 'tambah', 'jumlah' => 3, 'keterangan' => 'Beli baru'])->assertSessionHasNoErrors();
        $this->assertSame([7, 7], [$b->fresh()->stok, $b->fresh()->stok_total]);
        $this->actingAs($this->admin)->post("/admin/barang/{$b->id}/stok", ['arah' => 'kurang', 'jumlah' => 50])->assertSessionHasErrors('aksi');
        $this->assertSame(7, $b->fresh()->stok);

        // ubah & nonaktifkan => hilang dari katalog
        $this->actingAs($this->admin)->get("/admin/barang/{$b->id}/edit")->assertOk();
        $this->actingAs($this->admin)->put("/admin/barang/{$b->id}", ['kode_aset' => 'AST-TST-001', 'nama_barang' => 'Mic Wireless Pro', 'kategori_id' => $b->kategori_id,
            'kondisi_fisik' => 'Grade B', 'lokasi_penyimpanan' => 'Lemari AV'])->assertSessionHasNoErrors()->assertRedirect('/admin/barang');
        $this->assertFalse($b->fresh()->is_active);
        $this->get('/')->assertDontSee('AST-TST-001'); // kode aset tidak ikut pesan flash

        // hapus: boleh bila belum pernah dipinjam, ditolak bila pernah
        $this->actingAs($this->admin)->delete("/admin/barang/{$b->id}")->assertSessionHasNoErrors()->assertRedirect('/admin/barang');
        $this->assertNull(Barang::find($b->id));
        $this->ajukan();
        $this->actingAs($this->admin)->delete("/admin/barang/{$this->laptop->id}")->assertSessionHasErrors('aksi');
        $this->assertNotNull(Barang::find($this->laptop->id));
    }

    public function test_notifikasi_baca_dan_pusat_aktivitas(): void
    {
        $this->ajukan();
        $n = Notifikasi::where('user_id', $this->manager->id)->first();
        $this->actingAs($this->manager)->get('/notifikasi')->assertOk()->assertSee('Pengajuan baru');
        $this->actingAs($this->manager)->get("/notifikasi/{$n->id}/buka")->assertRedirect("/peminjaman/{$n->peminjaman_id}");
        $this->assertTrue($n->fresh()->is_read);

        $this->actingAs($this->manager)->post('/notifikasi/baca-semua')->assertSessionHasNoErrors();
        $this->assertSame(0, Notifikasi::where('user_id', $this->manager->id)->where('is_read', false)->count());

        // admin melihat semua aktivitas, pegawai hanya miliknya
        $this->actingAs($this->admin)->get('/aktivitas')->assertOk()->assertSee('Rian Hidayat');
        $this->actingAs($this->manager)->get('/aktivitas')->assertOk()->assertDontSee('Mengajukan peminjaman');
        $this->actingAs($this->pegawai)->get('/aktivitas?modul=peminjaman')->assertOk()->assertSee('Mengajukan peminjaman');
    }

    public function test_command_jatuh_tempo_dan_tidak_dobel(): void
    {
        $p = $this->ajukan(1);
        $this->actingAs($this->manager)->post("/peminjaman/{$p->id}/setujui");
        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/serahkan");
        $p->update(['tgl_kembali' => today()->subDay()]);

        $this->artisan('sipema:cek-jatuh-tempo')->assertSuccessful();
        $this->artisan('sipema:cek-jatuh-tempo')->assertSuccessful();
        $this->assertSame(1, Notifikasi::where('user_id', $this->pegawai->id)->where('tipe', 'terlambat')->count());
        $this->assertSame(1, Notifikasi::where('user_id', $this->admin->id)->where('tipe', 'terlambat')->count());
        $this->actingAs($this->admin)->get('/peminjaman')->assertSee('Terlambat');
    }

    public function test_crud_kategori_dan_guard_hapus(): void
    {
        $this->actingAs($this->admin)->get('/admin/kategori')->assertOk()->assertSee('Laptop & PC');
        $this->actingAs($this->admin)->get('/admin/kategori/create')->assertOk();

        $this->actingAs($this->admin)->post('/admin/kategori', ['nama_kategori' => 'Audio', 'deskripsi' => 'Mic dan speaker'])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/kategori');
        $k = \App\Models\Kategori::where('nama_kategori', 'Audio')->firstOrFail();
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'tambah_kategori', 'referensi_id' => $k->id]);

        // nama duplikat & kosong ditolak
        $this->actingAs($this->admin)->post('/admin/kategori', ['nama_kategori' => 'Audio'])->assertSessionHasErrors('nama_kategori');
        $this->actingAs($this->admin)->post('/admin/kategori', ['nama_kategori' => ''])->assertSessionHasErrors('nama_kategori');

        // ubah (boleh tetap memakai nama sendiri)
        $this->actingAs($this->admin)->get("/admin/kategori/{$k->id}/edit")->assertOk();
        $this->actingAs($this->admin)->put("/admin/kategori/{$k->id}", ['nama_kategori' => 'Audio', 'deskripsi' => 'baru'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->put("/admin/kategori/{$k->id}", ['nama_kategori' => 'AV & Multimedia'])->assertSessionHasErrors('nama_kategori');
        $this->assertSame('baru', $k->fresh()->deskripsi);

        // kategori terpakai tidak boleh dihapus, kategori kosong boleh
        $this->actingAs($this->admin)->delete("/admin/kategori/{$this->laptop->kategori_id}")->assertSessionHasErrors('aksi');
        $this->assertNotNull(\App\Models\Kategori::find($this->laptop->kategori_id));
        $this->actingAs($this->admin)->delete("/admin/kategori/{$k->id}")->assertSessionHasNoErrors()->assertRedirect('/admin/kategori');
        $this->assertNull(\App\Models\Kategori::find($k->id));

        // hanya admin
        $this->actingAs($this->manager)->get('/admin/kategori')->assertForbidden();
        $this->actingAs($this->pegawai)->post('/admin/kategori', ['nama_kategori' => 'X'])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/admin/kategori')->assertRedirect('/login');
    }

    public function test_halaman_transaksi_serah_terima_dan_pengembalian(): void
    {
        $p = $this->ajukan(2);
        $this->actingAs($this->manager)->post("/peminjaman/{$p->id}/setujui");

        // serah terima: muncul di daftar, aksi dari daftar kembali ke daftar
        $this->actingAs($this->admin)->get('/admin/serah-terima')->assertOk()->assertSee($p->kode_peminjaman)->assertSee('Catat penyerahan');
        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/serahkan", ['dari' => 'serah-terima'])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/serah-terima');
        $this->assertSame(3, $this->laptop->fresh()->stok);
        $this->actingAs($this->admin)->get('/admin/serah-terima')->assertOk()->assertSee('Diserahkan hari ini');

        // pengembalian: muncul di daftar, terlambat ditandai
        $p->update(['tgl_kembali' => today()->subDays(2)]);
        $this->actingAs($this->admin)->get('/admin/pengembalian')->assertOk()->assertSee($p->kode_peminjaman)->assertSee('Terlambat');
        $detail = $p->details()->first();
        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/kembali", ['dari' => 'pengembalian', 'kondisi' => [$detail->id => 'rusak'], 'catatan_admin' => 'lecet'])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/pengembalian');
        $this->assertSame(5, $this->laptop->fresh()->stok);
        $this->assertSame('rusak', $detail->fresh()->kondisi_kembali);
        $this->actingAs($this->admin)->get('/admin/pengembalian')->assertOk()->assertSee('Baru dikembalikan')->assertSee('Rusak');

        // error dari halaman transaksi tetap kembali ke halaman itu (peminjaman sudah selesai)
        $this->actingAs($this->admin)->post("/peminjaman/{$p->id}/serahkan", ['dari' => 'serah-terima'])
            ->assertRedirect('/admin/serah-terima')->assertSessionHasErrors('aksi');

        // tanpa parameter "dari" tetap ke halaman detail
        $p2 = $this->ajukan(1);
        $this->actingAs($this->manager)->post("/peminjaman/{$p2->id}/setujui");
        $this->actingAs($this->admin)->post("/peminjaman/{$p2->id}/serahkan")->assertRedirect("/peminjaman/{$p2->id}");

        // hak akses
        foreach (['/admin/serah-terima', '/admin/pengembalian'] as $url) {
            $this->actingAs($this->pegawai)->get($url)->assertForbidden();
            $this->actingAs($this->manager)->get($url)->assertForbidden();
        }
    }

    public function test_semua_halaman_tiap_role_render_tanpa_error(): void
    {
        $p = $this->ajukan();
        $urls = [
            $this->pegawai->id => ['/dashboard', '/peminjaman/buat?barang='.$this->laptop->id, '/peminjaman', "/peminjaman/{$p->id}", '/notifikasi', '/aktivitas', '/?q=mac&tersedia=1'],
            $this->manager->id => ['/dashboard', '/manager/approval', '/peminjaman?status=pending&q=rian', "/peminjaman/{$p->id}", '/barang/'.$this->laptop->id],
            $this->admin->id => ['/dashboard', '/admin/barang?status=menipis', '/admin/barang?q=mac', '/peminjaman', "/peminjaman/{$p->id}", '/aktivitas?modul=barang', '/barang/'.$this->laptop->id, '/admin/kategori', '/admin/kategori/create', '/admin/serah-terima', '/admin/pengembalian'],
        ];
        foreach ($urls as $uid => $list) {
            foreach ($list as $url) {
                $this->actingAs(User::find($uid))->get($url)->assertOk();
            }
        }
    }
}
