<?php

namespace Tests\Feature;

use App\Models\Kios;
use App\Models\PengaturanLangganan;
use App\Models\TagihanLangganan;
use App\Models\User;
use App\Services\QrisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LanggananTest extends TestCase
{
    use RefreshDatabase;

    protected function sampleStaticQris(): string
    {
        // Payload EMVCo QRIS Statis standar pengujian (5916 = 16 karakter STOKIFY OFFICIAL)
        $base = '00020101021126570011ID.DANA.WWW011893600915300000000102090000000010303UMI5204541153033605802ID5916STOKIFY OFFICIAL6008JAYAPURA6304';

        return $base . QrisService::crc16Ccitt($base);
    }

    public function test_qris_service_mengunci_nominal_otomatis_dengan_crc16_valid(): void
    {
        $this->assertEquals('29B1', QrisService::crc16Ccitt('123456789'));

        $static = $this->sampleStaticQris();
        $dynamic = QrisService::generateDynamic($static, 35147);

        $this->assertNotNull($dynamic);
        $tags = QrisService::parseTlv($dynamic);
        $this->assertNotNull($tags);
        $this->assertEquals('12', $tags['01']);
        $this->assertEquals('35147', $tags['54']);

        // Pastikan checksum 4 karakter terakhir cocok
        $withoutCrc = substr($dynamic, 0, -4);
        $expectedCrc = QrisService::crc16Ccitt($withoutCrc);
        $this->assertEquals($expectedCrc, substr($dynamic, -4));
    }

    public function test_pendaftaran_kios_baru_otomatis_mendapat_trial_7_hari_dan_owner_unlimited(): void
    {
        // 1. Kios pelanggan biasa -> trial 7 hari
        $this->post('/daftar', [
            'nama_kios' => 'Kios Pelanggan Baru',
            'name' => 'Budi Santoso',
            'username' => 'budi_kios',
            'email' => 'budi@kiosbaru.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $kiosPelanggan = Kios::where('nama_kios', 'Kios Pelanggan Baru')->firstOrFail();
        $this->assertEquals('trial', $kiosPelanggan->tipe_langganan);
        $this->assertNotNull($kiosPelanggan->langganan_berakhir_pada);
        $this->assertFalse($kiosPelanggan->isLanggananKedaluwarsa());
        $this->assertEquals(7, $kiosPelanggan->sisaHariLangganan());

        auth()->logout();

        // 2. Akun owner resmi stokify.app27@gmail.com -> unlimited & superadmin
        $this->post('/daftar', [
            'nama_kios' => 'Kios Utama Stokify',
            'name' => 'Owner Stokify',
            'username' => 'owner_stokify',
            'email' => 'stokify.app27@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $owner = User::where('email', 'stokify.app27@gmail.com')->firstOrFail();
        $this->assertTrue($owner->isSuperAdmin());
        $this->assertTrue($owner->kios->isLanggananUnlimited());
    }

    public function test_siklus_penuh_trial_habis_pilih_paket_anti_duplikat_bukti_dan_konfirmasi_superadmin(): void
    {
        Storage::fake('local');

        // Siapkan pengaturan QRIS Super Admin
        $pengaturan = PengaturanLangganan::ambilAtauBuat();
        $pengaturan->update([
            'qris_payload' => $this->sampleStaticQris(),
            'qris_merchant_name' => 'STOKIFY OFFICIAL',
        ]);

        // Siapkan Super Admin
        $kiosOwner = Kios::create(['nama_kios' => 'Kios Owner', 'status' => 'aktif']);
        $superAdmin = new User([
            'kios_id' => $kiosOwner->id,
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'stokify.app27@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_aktif' => true,
        ]);
        $superAdmin->is_superadmin = true;
        $superAdmin->save();

        // Siapkan Kios A yang masa trial-nya sudah habis
        $kiosA = new Kios(['nama_kios' => 'Kios Maju Bersama', 'status' => 'aktif']);
        $kiosA->tipe_langganan = 'trial';
        $kiosA->langganan_berakhir_pada = now('Asia/Jayapura')->subHour();
        $kiosA->save();

        $adminA = User::create([
            'kios_id' => $kiosA->id,
            'name' => 'Admin Maju',
            'username' => 'admin_maju',
            'email' => 'maju@kios.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_aktif' => true,
        ]);

        // Siapkan Kios B untuk uji anti-screenshot kembar & larangan akses Super Admin
        $kiosB = new Kios(['nama_kios' => 'Kios Kedua', 'status' => 'aktif']);
        $kiosB->tipe_langganan = 'trial';
        $kiosB->langganan_berakhir_pada = now('Asia/Jayapura')->subHour();
        $kiosB->save();

        $adminB = User::create([
            'kios_id' => $kiosB->id,
            'name' => 'Admin Kedua',
            'username' => 'admin_kedua',
            'email' => 'kedua@kios.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_aktif' => true,
        ]);

        // 1. Kios A yang trial-nya habis otomatis dikunci & diarahkan ke /langganan
        $this->actingAs($adminA);
        $this->get(route('admin.dashboard'))->assertRedirect(route('langganan.index'));
        $this->get(route('kasir.index'))->assertRedirect(route('langganan.index'));
        $this->get(route('langganan.index'))->assertOk()->assertSee('Masa Aktif Kios Telah Berakhir');

        // Admin biasa dilarang membuka panel Super Admin
        $this->get(route('superadmin.langganan.index'))->assertForbidden();

        // 2. Kios A memilih Paket 1 Bulan (Rp 35.000) -> dapat kode unik & QRIS nominal terkunci
        $this->post(route('langganan.pilih_paket'), ['paket' => '1_bulan'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success')
            ->assertRedirect(route('langganan.index'));

        $tagihanA = TagihanLangganan::withoutGlobalScopes()->where('kios_id', $kiosA->id)->firstOrFail();
        $this->assertEquals(35000, $tagihanA->harga_dasar);
        $this->assertGreaterThanOrEqual(1, $tagihanA->kode_unik);
        $this->assertEquals(35000 + $tagihanA->kode_unik, $tagihanA->total_bayar);
        $this->assertNotNull($tagihanA->qris_dinamis);
        $this->assertEquals((string) $tagihanA->total_bayar, QrisService::parseTlv($tagihanA->qris_dinamis)['54']);

        // 3. Kios A mengunggah screenshot bukti pembayaran
        $buktiAsli = UploadedFile::fake()->image('bukti-qris-asli.png', 400, 600);
        $this->post(route('langganan.unggah_bukti', $tagihanA->id), [
            'bukti_bayar' => $buktiAsli,
        ])->assertRedirect(route('langganan.index'));

        $tagihanA->refresh();
        $this->assertEquals('menunggu_verifikasi', $tagihanA->status);

        // 4. Kios B memilih paket lalu mencoba mencuri / mengunggah file screenshot yang sama -> DITOLAK!
        $this->actingAs($adminB);
        $this->post(route('langganan.pilih_paket'), ['paket' => '1_bulan'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $tagihanB = TagihanLangganan::withoutGlobalScopes()->where('kios_id', $kiosB->id)->firstOrFail();

        // Pastikan kode unik Kios B tidak kembar dengan Kios A
        $this->assertNotEquals($tagihanA->kode_unik, $tagihanB->kode_unik);

        $resCurang = $this->post(route('langganan.unggah_bukti', $tagihanB->id), [
            'bukti_bayar' => $buktiAsli,
        ]);
        $resCurang->assertSessionHasErrors('bukti_bayar');
        $this->assertEquals('menunggu_pembayaran', $tagihanB->fresh()->status);

        // 5. Super Admin menyetujui pembayaran Kios A -> Kios A langsung aktif 30 hari!
        $this->actingAs($superAdmin);
        $this->get(route('superadmin.langganan.index'))->assertOk()->assertSee('Kios Maju Bersama');
        $this->post(route('superadmin.langganan.setujui', $tagihanA->id))
            ->assertRedirect(route('superadmin.langganan.index'));

        $kiosA->refresh();
        $this->assertFalse($kiosA->isLanggananKedaluwarsa());
        $this->assertEquals('berbayar', $kiosA->tipe_langganan);
        $this->assertEquals(30, $kiosA->sisaHariLangganan());

        // 6. Kios A kini bisa masuk ke Dashboard & Kasir POS kembali
        $this->actingAs($adminA);
        $this->get(route('admin.dashboard'))->assertOk();
    }
}
