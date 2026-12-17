<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SipemaFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $namaRole): User
    {
        $role = Role::create([
            'nama' => $namaRole,
        ]);

        return User::create([
            'name' => 'User Testing',
            'email' => $namaRole . '@testing.com',
            'password' => 'password123',
            'role_id' => $role->id,
            'status_akun' => 'aktif',
        ]);
    }

    private function buatBarang(): Barang
    {
        $kategori = Kategori::create([
            'nama_kategori' => 'Elektronik',
            'deskripsi' => 'Kategori pengujian',
        ]);

        return Barang::create([
            'kode_aset' => 'TEST-001',
            'nama_barang' => 'Laptop Testing',
            'kategori_id' => $kategori->id,
            'stok' => 5,
            'kondisi_fisik' => 'Baik',
            'lokasi_penyimpanan' => 'Gudang',
            'spesifikasi' => 'Laptop untuk pengujian',
        ]);
    }

    public function test_admin_dapat_mengakses_lokasi_penyimpanan(): void
    {
        $admin = $this->buatUser('admin');

        $this->actingAs($admin)
            ->get('/lokasi-penyimpanan')
            ->assertStatus(200);
    }

    public function test_pegawai_tidak_dapat_mengakses_lokasi_penyimpanan(): void
    {
        $pegawai = $this->buatUser('pegawai');

        $this->actingAs($pegawai)
            ->get('/lokasi-penyimpanan')
            ->assertForbidden();
    }

    public function test_pegawai_dapat_mengirim_laporan_kerusakan(): void
    {
        $pegawai = $this->buatUser('pegawai');
        $barang = $this->buatBarang();

        $this->actingAs($pegawai)
            ->post('/laporan-kerusakan', [
                'barang_id' => $barang->id,
                'judul_laporan' => 'Laptop Rusak',
                'deskripsi_kerusakan' => 'Laptop tidak dapat dinyalakan.',
                'tanggal_kerusakan' => '2026-12-18',
            ])
            ->assertRedirect(route('laporan-kerusakan.index'));

        $this->assertDatabaseHas('laporan_kerusakan', [
            'barang_id' => $barang->id,
            'user_id' => $pegawai->id,
            'judul_laporan' => 'Laptop Rusak',
            'status' => 'menunggu',
        ]);
    }

    public function test_admin_dapat_memperbarui_status_laporan(): void
    {
        $admin = $this->buatUser('admin');
        $pegawai = $this->buatUser('pegawai');
        $barang = $this->buatBarang();

        $laporan = \App\Models\LaporanKerusakan::create([
            'barang_id' => $barang->id,
            'user_id' => $pegawai->id,
            'judul_laporan' => 'Laptop Rusak',
            'deskripsi_kerusakan' => 'Laptop tidak menyala.',
            'tanggal_kerusakan' => '2026-12-18',
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin)
            ->patch('/laporan-kerusakan/' . $laporan->id, [
                'status' => 'diproses',
                'catatan_admin' => 'Sedang diperiksa.',
            ])
            ->assertRedirect(route('laporan-kerusakan.index'));

        $this->assertDatabaseHas('laporan_kerusakan', [
            'id' => $laporan->id,
            'status' => 'diproses',
            'catatan_admin' => 'Sedang diperiksa.',
        ]);
    }
}
