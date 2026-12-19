<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Kios;
use App\Models\LogAktivitas;
use App\Models\ShiftKasir;
use App\Models\User;
use App\Services\QrisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QrisKiosTest extends TestCase
{
    use RefreshDatabase;

    protected function sampleStaticQris(string $merchant = 'WARUNG MAJU JAYA'): string
    {
        $len = sprintf('%02d', strlen($merchant));
        $base = '00020101021126570011ID.DANA.WWW011893600915300000000102090000000010303UMI5204541153033605802ID59'
            . $len . $merchant . '6008JAYAPURA6304';

        return $base . QrisService::crc16Ccitt($base);
    }

    protected function buatKiosDenganAdmin(string $nama, string $suffix): array
    {
        $kios = Kios::create([
            'nama_kios' => $nama,
            'alamat' => 'Jl. Contoh ' . $suffix,
            'status' => 'aktif',
        ]);
        $kios->forceFill([
            'tipe_langganan' => 'trial',
            'langganan_berakhir_pada' => now()->addDays(7),
        ])->save();

        $admin = User::create([
            'kios_id' => $kios->id,
            'name' => 'Admin ' . $suffix,
            'username' => 'admin_' . strtolower($suffix),
            'email' => 'admin_' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_aktif' => true,
        ]);

        return [$kios, $admin];
    }

    public function test_admin_dapat_unggah_validasi_ganti_dan_hapus_qris_kios_dengan_log(): void
    {
        Storage::fake('local');
        [$kios, $admin] = $this->buatKiosDenganAdmin('Warung Maju', 'A');

        // 1. Tolak form kosong
        $this->actingAs($admin)
            ->post(route('admin.kios.qris.update'), [])
            ->assertSessionHasErrors('qris_image');

        // 2. Tolak payload bukan standar EMVCo
        $this->actingAs($admin)
            ->post(route('admin.kios.qris.update'), [
                'qris_payload' => 'BUKAN-QRIS-VALID',
            ])
            ->assertSessionHasErrors('qris_payload');

        // 3. Unggah gambar + payload valid -> nama merchant otomatis diekstrak dari Tag 59
        $fotoPertama = UploadedFile::fake()->image('qris-1.png', 400, 400);
        $payload = $this->sampleStaticQris('WARUNG MAJU JAYA');

        $this->actingAs($admin)
            ->post(route('admin.kios.qris.update'), [
                'qris_image' => $fotoPertama,
                'qris_payload' => $payload,
                'qris_merchant_name' => '',
            ])
            ->assertRedirect(route('admin.kios.index'))
            ->assertSessionHas('success');

        $kios->refresh();
        $this->assertTrue($kios->hasQris());
        $this->assertTrue($kios->hasQrisDinamis());
        $this->assertEquals('WARUNG MAJU JAYA', $kios->qris_merchant_name);
        $this->assertNotNull($kios->qris_image_path);
        Storage::disk('local')->assertExists($kios->qris_image_path);
        $pathLama = $kios->qris_image_path;

        $this->assertDatabaseHas('log_aktivitas', [
            'kios_id' => $kios->id,
            'aksi' => 'kios.qris_ubah',
        ]);

        // 4. Ubah identitas kios tidak menghapus QRIS
        $this->actingAs($admin)
            ->put(route('admin.kios.update'), [
                'nama_kios' => 'Warung Maju Baru',
                'alamat' => 'Jl. Baru',
                'no_telepon' => '08120000000',
            ])
            ->assertRedirect(route('admin.kios.index'));

        $kios->refresh();
        $this->assertEquals($payload, $kios->qris_payload);
        $this->assertEquals($pathLama, $kios->qris_image_path);

        // 5. Ganti dengan gambar cadangan saja (payload kosong) -> file lama terhapus
        $fotoKedua = UploadedFile::fake()->image('qris-2.jpg', 300, 300);
        $this->actingAs($admin)
            ->post(route('admin.kios.qris.update'), [
                'qris_image' => $fotoKedua,
                'qris_payload' => '',
                'qris_merchant_name' => 'Warung Cadangan',
            ])
            ->assertRedirect(route('admin.kios.index'));

        $kios->refresh();
        $this->assertTrue($kios->hasQris());
        $this->assertFalse($kios->hasQrisDinamis());
        $this->assertEquals('Warung Cadangan', $kios->qris_merchant_name);
        Storage::disk('local')->assertMissing($pathLama);
        Storage::disk('local')->assertExists($kios->qris_image_path);
        $pathBaru = $kios->qris_image_path;

        // 6. Hapus QRIS -> file dan kolom bersih + tercatat log
        $this->actingAs($admin)
            ->delete(route('admin.kios.qris.destroy'))
            ->assertRedirect(route('admin.kios.index'));

        $kios->refresh();
        $this->assertFalse($kios->hasQris());
        Storage::disk('local')->assertMissing($pathBaru);
        $this->assertDatabaseHas('log_aktivitas', [
            'kios_id' => $kios->id,
            'aksi' => 'kios.qris_hapus',
        ]);
        $this->assertGreaterThanOrEqual(2, LogAktivitas::withoutGlobalScopes()->where('kios_id', $kios->id)->count());
    }

    public function test_kasir_ditolak_ubah_qris_dan_isolasi_multi_tenant_gambar_terjaga(): void
    {
        Storage::fake('local');
        [$kiosA, $adminA] = $this->buatKiosDenganAdmin('Kios Alpha', 'Alpha');
        [$kiosB, $adminB] = $this->buatKiosDenganAdmin('Kios Beta', 'Beta');

        $kasirA = User::create([
            'kios_id' => $kiosA->id,
            'name' => 'Kasir Alpha',
            'username' => 'kasir_alpha',
            'email' => 'kasir_alpha@example.test',
            'password' => Hash::make('password123'),
            'role' => 'kasir',
            'is_aktif' => true,
        ]);

        // Admin A unggah QRIS
        $this->actingAs($adminA)->post(route('admin.kios.qris.update'), [
            'qris_image' => UploadedFile::fake()->image('alpha.png', 200, 200),
            'qris_payload' => $this->sampleStaticQris('KIOS ALPHA'),
        ])->assertRedirect(route('admin.kios.index'));

        // Kasir A ditolak mengubah atau menghapus QRIS, tetapi boleh melihat gambar QRIS kios sendiri
        $this->flushSession();
        $this->actingAs($kasirA)
            ->post(route('admin.kios.qris.update'), ['qris_payload' => $this->sampleStaticQris('CURANG')])
            ->assertStatus(403);
        $this->actingAs($kasirA)
            ->delete(route('admin.kios.qris.destroy'))
            ->assertStatus(403);
        $this->actingAs($kasirA)
            ->get(route('kasir.qris_image'))
            ->assertOk();

        // Admin B (belum punya QRIS) tidak pernah mendapat gambar QRIS Kios A
        $this->flushSession();
        $this->actingAs($adminB)
            ->get(route('kasir.qris_image'))
            ->assertStatus(404);
    }

    public function test_transaksi_qris_ditolak_saat_kios_belum_atur_qris_dan_diterima_setelah_diatur(): void
    {
        Storage::fake('local');
        [$kios, $admin] = $this->buatKiosDenganAdmin('Kios Kasir', 'Kasir');

        $kategori = Kategori::withoutGlobalScopes()->create([
            'kios_id' => $kios->id,
            'nama' => 'Minuman',
        ]);
        $barang = Barang::withoutGlobalScopes()->create([
            'kios_id' => $kios->id,
            'kategori_id' => $kategori->id,
            'kode' => 'MNM-001',
            'nama' => 'Air Mineral',
            'satuan' => 'pcs',
            'harga_modal' => 2000,
            'harga_jual' => 5000,
            'stok' => 10,
            'stok_minimum' => 2,
            'is_aktif' => true,
        ]);
        ShiftKasir::withoutGlobalScopes()->create([
            'kios_id' => $kios->id,
            'user_id' => $admin->id,
            'waktu_buka' => now(),
            'modal_awal' => 50000,
            'status' => 'berjalan',
        ]);

        // Saat belum ada QRIS: layar POS menampilkan pesan belum diatur dan POST qris ditolak 422
        $this->actingAs($admin)
            ->get(route('kasir.index'))
            ->assertOk()
            ->assertSee('QRIS Kios Belum Diatur');

        $this->actingAs($admin)
            ->postJson(route('kasir.penjualan.store'), [
                'token' => 'tok-qris-1',
                'bayar' => 5000,
                'metode_bayar' => 'qris',
                'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('metode_bayar');

        // Setelah QRIS diatur: layar POS menampilkan nama merchant & POST qris sukses
        $this->actingAs($admin)->post(route('admin.kios.qris.update'), [
            'qris_payload' => $this->sampleStaticQris('KIOS KASIR OK'),
        ])->assertRedirect(route('admin.kios.index'));

        $this->actingAs($admin)
            ->get(route('kasir.index'))
            ->assertOk()
            ->assertSee('KIOS KASIR OK')
            ->assertDontSee('QRIS Kios Belum Diatur');

        $this->actingAs($admin)
            ->postJson(route('kasir.penjualan.store'), [
                'token' => 'tok-qris-2',
                'bayar' => 5000,
                'metode_bayar' => 'qris',
                'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('penjualan.metode_bayar', 'qris');
    }
}
