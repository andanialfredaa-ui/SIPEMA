<?php
namespace Tests\Feature;

use App\Models\{Barang, Kategori, Peminjaman, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnggotaDuaTest extends TestCase
{
    use RefreshDatabase;

    private Barang $laptop;

    // ID tidak boleh ditulis tetap: di PostgreSQL urutan ID tidak diulang antar tes.
    protected function setUp(): void { parent::setUp(); $this->seed(); $this->laptop = Barang::where('kode_aset', 'AST-LTP-001')->firstOrFail(); }

    private function stok(): int { return (int) Barang::whereKey($this->laptop->id)->value('stok'); }

    private function asRole(string $role) { return $this->actingAs(User::whereHas('role', fn ($q) => $q->where('nama', $role))->firstOrFail()); }

    /** Ajukan (pegawai) lalu setujui (manager) memakai endpoint Anggota 1. Mengembalikan peminjaman. */
    private function disetujui(int $n = 3): Peminjaman
    {
        $this->asRole('pegawai')->post('/peminjaman', ['barang_id' => $this->laptop->id, 'jumlah' => $n,
            'tanggal_pinjam' => today()->toDateString(), 'tanggal_kembali' => today()->addDays(2)->toDateString(), 'tujuan' => 'Rapat']);
        $p = Peminjaman::latest('id')->firstOrFail();
        $this->asRole('manager')->patch("/peminjaman/{$p->id}", ['keputusan' => 'disetujui']);
        return $p->fresh();
    }

    public function test_katalog_guest_cari_filter_dan_tersedia(): void
    {
        $this->get('/')->assertOk()->assertSee('MacBook Pro M2 14')->assertSee('Masuk untuk meminjam');
        $this->get('/?q=macbook')->assertOk()->assertSee('MacBook')->assertDontSee('Dell UltraSharp');   // tak peka huruf besar/kecil
        $this->get('/?q=ast-prj')->assertOk()->assertSee('Epson');                                         // cari lewat kode
        $this->get('/?kategori='.Kategori::where('nama_kategori', 'Display & Monitor')->value('id'))->assertOk()->assertSee('Dell UltraSharp')->assertDontSee('MacBook');
        Barang::where('kode_aset', 'AST-PRJ-012')->update(['stok' => 0]);
        $this->get('/')->assertSee('Stok habis');
        $this->get('/?tersedia=1')->assertOk()->assertDontSee('Epson');
    }

    public function test_dashboard_per_role(): void
    {
        $this->disetujui(3);
        $this->asRole('admin')->get('/dashboard')->assertOk()->assertSee('Antrian serah terima')->assertSee('Menunggu serah terima')->assertSee('Stok menipis');
        $this->asRole('pegawai')->get('/dashboard')->assertOk()->assertSee('Peminjaman terakhir')->assertSee('Siap diambil');
        $this->asRole('manager')->get('/dashboard')->assertOk()->assertSee('Antrian persetujuan');
        $this->get('/admin')->assertForbidden();
    }

    public function test_nav_sesuai_role_dan_badge(): void
    {
        $this->disetujui();
        $this->asRole('admin')->get('/dashboard')->assertSee('Serah Terima')->assertSee('Kategori')->assertSee('Pengembalian');
        $this->asRole('pegawai')->get('/dashboard')->assertSee('Peminjaman Saya')->assertDontSee('Serah Terima');
        $this->asRole('manager')->get('/dashboard')->assertSee('Persetujuan')->assertDontSee('Serah Terima');
    }

    public function test_crud_kategori_dan_guard(): void
    {
        $this->asRole('admin')->get('/kategori')->assertOk()->assertSee('Laptop & PC');
        $this->get('/kategori/create')->assertOk();
        $this->post('/kategori', ['nama_kategori' => 'Audio', 'deskripsi' => 'Mic'])->assertRedirect('/kategori');
        $k = Kategori::where('nama_kategori', 'Audio')->firstOrFail();
        $this->post('/kategori', ['nama_kategori' => 'audio'])->assertSessionHasErrors('nama_kategori');   // duplikat tak peka huruf
        $this->post('/kategori', ['nama_kategori' => ''])->assertSessionHasErrors('nama_kategori');
        $this->get("/kategori/{$k->id}/edit")->assertOk();
        $this->put("/kategori/{$k->id}", ['nama_kategori' => 'Audio', 'deskripsi' => 'baru'])->assertRedirect('/kategori');
        $this->put("/kategori/{$k->id}", ['nama_kategori' => 'Laptop & PC'])->assertSessionHasErrors('nama_kategori');
        $this->assertSame('baru', $k->fresh()->deskripsi);
        $this->get('/kategori?q=aud')->assertSee('Audio')->assertDontSee('Laptop');
        $this->delete("/kategori/{$this->laptop->kategori_id}")->assertSessionHasErrors('kategori');   // masih dipakai barang
        $this->assertNotNull(Kategori::find($this->laptop->kategori_id));
        $this->delete("/kategori/{$k->id}")->assertRedirect('/kategori');
        $this->assertNull(Kategori::find($k->id));
    }

    public function test_hak_akses_halaman_anggota_dua(): void
    {
        foreach (['/kategori', '/serah-terima', '/pengembalian'] as $url) {
            $this->get($url)->assertRedirect('/login');
            $this->asRole('pegawai')->get($url)->assertForbidden();
            $this->asRole('manager')->get($url)->assertForbidden();
            $this->asRole('admin')->get($url)->assertOk();
            auth()->logout();
        }
        $p = $this->disetujui();
        $this->asRole('pegawai')->post("/serah-terima/{$p->id}")->assertForbidden();
        $this->asRole('manager')->post("/pengembalian/{$p->id}", ['jumlah_kembali' => 1])->assertForbidden();
    }

    public function test_serah_terima_tidak_mengubah_stok(): void
    {
        $p = $this->disetujui(3);
        $this->assertSame(12, $this->stok());                                   // dipotong saat persetujuan (Anggota 1)
        $this->asRole('admin')->get('/serah-terima')->assertOk()->assertSee('MacBook Pro M2 14')->assertSee('Catat serah terima');
        $this->post("/serah-terima/{$p->id}", ['catatan_serah_terima' => 'Lengkap'])->assertRedirect('/serah-terima')->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame('dipinjam', $p->status);
        $this->assertSame('Lengkap', $p->catatan_serah_terima);
        $this->assertSame(auth()->id(), $p->diserahkan_oleh);
        $this->assertNotNull($p->diserahkan_pada);
        $this->assertSame(12, $this->stok(), 'serah terima tidak boleh mengubah stok');

        // kirim ulang: ditolak, tidak ada efek
        $this->post("/serah-terima/{$p->id}")->assertSessionHasErrorsIn("p{$p->id}", 'status');
        $this->assertSame(12, $this->stok());
    }

    public function test_serah_terima_hanya_untuk_status_disetujui(): void
    {
        $this->asRole('pegawai')->post('/peminjaman', ['barang_id' => $this->laptop->id, 'jumlah' => 1, 'tanggal_pinjam' => today()->toDateString(),
            'tanggal_kembali' => today()->toDateString(), 'tujuan' => 'x']);
        $p = Peminjaman::firstOrFail();                                                  // masih menunggu
        $this->asRole('admin')->post("/serah-terima/{$p->id}")->assertSessionHasErrorsIn("p{$p->id}", 'status');
        $this->assertSame('menunggu', $p->fresh()->status);
        $this->asRole('admin')->post('/pengembalian/'.$p->id, ['jumlah_kembali' => 1])->assertSessionHasErrorsIn("p{$p->id}", 'status');
    }

    public function test_pengembalian_penuh_menambah_stok_sekali(): void
    {
        $p = $this->disetujui(3);
        $this->asRole('admin')->post("/serah-terima/{$p->id}");
        $this->assertSame(12, $this->stok());

        $this->get('/pengembalian')->assertOk()->assertSee('MacBook Pro M2 14')->assertSee('Terima pengembalian');
        $this->post("/pengembalian/{$p->id}", ['jumlah_kembali' => 3])->assertRedirect('/pengembalian')->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame(['dikembalikan', 3], [$p->status, $p->jumlah_kembali]);
        $this->assertSame(15, $this->stok());

        // kirim ganda tidak menambah lagi
        $this->post("/pengembalian/{$p->id}", ['jumlah_kembali' => 3])->assertSessionHasErrorsIn("p{$p->id}", 'status');
        $this->assertSame(15, $this->stok());
        $this->get('/pengembalian')->assertOk()->assertSee('Pengembalian terbaru');
    }

    public function test_pengembalian_sebagian_wajib_catatan(): void
    {
        $p = $this->disetujui(3);
        $this->asRole('admin')->post("/serah-terima/{$p->id}");
        $bag = "p{$p->id}";

        $this->post("/pengembalian/{$p->id}", ['jumlah_kembali' => 2])->assertSessionHasErrorsIn($bag, 'catatan_pengembalian');
        $this->post("/pengembalian/{$p->id}", ['jumlah_kembali' => 4])->assertSessionHasErrorsIn($bag, 'jumlah_kembali');
        $this->post("/pengembalian/{$p->id}", ['jumlah_kembali' => -1])->assertSessionHasErrorsIn($bag, 'jumlah_kembali');
        $this->assertSame('dipinjam', $p->fresh()->status);
        $this->assertSame(12, $this->stok());

        $this->post("/pengembalian/{$p->id}", ['jumlah_kembali' => 2, 'catatan_pengembalian' => '1 unit layar retak'])->assertSessionHasNoErrors();
        $this->assertSame(14, $this->stok());                                    // hanya unit yang kembali
        $this->assertSame('1 unit layar retak', $p->fresh()->catatan_pengembalian);
    }

    public function test_terlambat_tampil_di_pengembalian_dan_dashboard(): void
    {
        $p = $this->disetujui(1);
        $this->asRole('admin')->post("/serah-terima/{$p->id}");
        Peminjaman::whereKey($p->id)->update(['tanggal_kembali' => today()->subDays(2)->toDateString()]);
        $this->get('/pengembalian')->assertOk()->assertSee('Terlambat')->assertSee('terlambat 2 hari');
        $this->get('/dashboard')->assertOk()->assertSee('Terlambat kembali');
        $this->asRole('pegawai')->get('/dashboard')->assertSee('melewati batas kembali');
    }

    public function test_alur_penuh_stok_konsisten(): void
    {
        $awal = $this->stok();
        $p = $this->disetujui(5);
        $this->assertSame($awal - 5, $this->stok());
        $this->asRole('admin')->post("/serah-terima/{$p->id}");
        $this->assertSame($awal - 5, $this->stok());
        $this->post("/pengembalian/{$p->id}", ['jumlah_kembali' => 5]);
        $this->assertSame($awal, $this->stok());
    }
}
