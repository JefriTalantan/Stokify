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

        // Admin biasa dilarang membuka panel Super Admin & optimasi (404 agar halaman tidak terdeteksi)
        $this->get(route('superadmin.langganan.index'))->assertNotFound();
        $this->get(route('admin.optimasi'))->assertNotFound();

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
        $this->flushSession();
        $this->actingAs($adminB);
        $this->post(route('langganan.pilih_paket'), ['paket' => '1_bulan'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success')
            ->assertRedirect(route('langganan.index'));
        $tagihanB = TagihanLangganan::withoutGlobalScopes()->where('kios_id', $kiosB->id)->firstOrFail();

        // Pastikan kode unik Kios B tidak kembar dengan Kios A
        $this->assertNotEquals($tagihanA->kode_unik, $tagihanB->kode_unik);

        // Pastikan Kios B tidak bisa mengintip bukti pembayaran milik Kios A (isolasi tenant)
        $this->get(route('langganan.bukti', $tagihanA->id))->assertNotFound();

        $buktiDuplikat = UploadedFile::fake()->createWithContent(
            'bukti-curang.png',
            file_get_contents($buktiAsli->getRealPath())
        );
        $resCurang = $this->post(route('langganan.unggah_bukti', $tagihanB->id), [
            'bukti_bayar' => $buktiDuplikat,
        ]);
        $resCurang->assertSessionHasErrors('bukti_bayar');
        $this->assertEquals('menunggu_pembayaran', $tagihanB->fresh()->status);

        // Kios B bisa membatalkan tagihan yang belum dibayar
        $this->post(route('langganan.batal', $tagihanB->id))
            ->assertRedirect(route('langganan.index'));
        $this->assertEquals('dibatalkan', $tagihanB->fresh()->status);

        // 5. Super Admin menyetujui pembayaran Kios A -> Kios A langsung aktif 30 hari!
        $this->flushSession();
        $this->actingAs($superAdmin);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Optimalkan Sistem');
        $this->get(route('superadmin.langganan.index'))->assertOk()->assertSee('Kios Maju Bersama');
        $this->get(route('langganan.bukti', $tagihanA->id))->assertOk();
        $this->post(route('superadmin.langganan.setujui', $tagihanA->id))
            ->assertRedirect(route('superadmin.langganan.index'));

        $kiosA->refresh();
        $this->assertFalse($kiosA->isLanggananKedaluwarsa());
        $this->assertEquals('berbayar', $kiosA->tipe_langganan);
        $this->assertEquals(30, $kiosA->sisaHariLangganan());

        // 6. Kios A kini bisa masuk ke Dashboard & Kasir POS kembali, namun tetap 404 & tidak melihat menu khusus Super Admin
        $this->flushSession();
        $this->actingAs($adminA);
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Optimalkan Sistem')->assertDontSee('SUPER ADMIN');
        $this->get(route('superadmin.langganan.index'))->assertNotFound();
        $this->get(route('admin.optimasi'))->assertNotFound();

        // 7. Perpanjangan lebih awal: Kios A pilih paket 1 bulan lagi & disetujui -> sisa hari menjadi ~60 hari
        $this->post(route('langganan.pilih_paket'), ['paket' => '1_bulan'])->assertSessionHas('success');
        $tagihanA2 = TagihanLangganan::withoutGlobalScopes()
            ->where('kios_id', $kiosA->id)
            ->where('status', 'menunggu_pembayaran')
            ->firstOrFail();
        $this->post(route('langganan.unggah_bukti', $tagihanA2->id), [
            'bukti_bayar' => UploadedFile::fake()->image('bukti-perpanjang.png', 300, 500),
        ])->assertSessionHas('success');

        $this->flushSession();
        $this->actingAs($superAdmin);
        $this->post(route('superadmin.langganan.setujui', $tagihanA2->id))->assertSessionHas('success');
        $this->assertEquals(60, $kiosA->fresh()->sisaHariLangganan());
    }

    public function test_kasir_terkunci_saat_kios_habis_dan_superadmin_dapat_menolak_serta_mengatur_qris(): void
    {
        Storage::fake('local');

        $kiosOwner = Kios::create(['nama_kios' => 'Kios Owner', 'status' => 'aktif']);
        $superAdmin = new User([
            'kios_id' => $kiosOwner->id,
            'name' => 'Super Admin',
            'username' => 'sa_owner',
            'email' => 'stokify.app27@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_aktif' => true,
        ]);
        $superAdmin->is_superadmin = true;
        $superAdmin->save();

        $kios = new Kios(['nama_kios' => 'Kios Uji Kasir', 'status' => 'aktif']);
        $kios->tipe_langganan = 'trial';
        $kios->langganan_berakhir_pada = now('Asia/Jayapura')->subMinutes(10);
        $kios->save();

        $admin = User::create([
            'kios_id' => $kios->id,
            'name' => 'Admin Uji',
            'username' => 'admin_uji_k',
            'email' => 'admin_uji@kios.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_aktif' => true,
        ]);
        $kasir = User::create([
            'kios_id' => $kios->id,
            'name' => 'Kasir Uji',
            'username' => 'kasir_uji_k',
            'email' => null,
            'password' => Hash::make('password123'),
            'role' => 'kasir',
            'is_aktif' => true,
        ]);

        // Kasir diarahkan ke layar terkunci saat kios expired dan dilarang membuat tagihan
        $this->actingAs($kasir);
        $this->get(route('kasir.index'))->assertRedirect(route('langganan.index'));
        $this->get(route('langganan.index'))->assertOk()->assertSee('Akses Kios Terkunci Sementara');
        $this->post(route('langganan.pilih_paket'), ['paket' => '1_bulan'])->assertForbidden();

        // Admin buat tagihan sebelum QRIS diatur -> upload bukti -> Super Admin tolak
        $this->flushSession();
        $this->actingAs($admin);
        $this->post(route('langganan.pilih_paket'), ['paket' => '1_bulan'])->assertSessionHas('success');
        $tagihan = TagihanLangganan::withoutGlobalScopes()->where('kios_id', $kios->id)->firstOrFail();
        $this->assertNull($tagihan->qris_dinamis);

        // Super Admin tolak QRIS tidak valid, lalu simpan QRIS valid -> tagihan pending otomatis mendapat qris_dinamis
        $this->flushSession();
        $this->actingAs($superAdmin);
        $this->post(route('superadmin.langganan.pengaturan'), [
            'hari_trial' => 7,
            'harga_1_bulan' => 35000,
            'harga_6_bulan' => 159000,
            'harga_1_tahun' => 299000,
            'qris_payload' => 'INVALID-QR-STRING',
            'email_admin' => 'stokify.app27@gmail.com',
        ])->assertSessionHasErrors('qris_payload');

        $this->post(route('superadmin.langganan.pengaturan'), [
            'hari_trial' => 7,
            'harga_1_bulan' => 35000,
            'harga_6_bulan' => 159000,
            'harga_1_tahun' => 299000,
            'qris_payload' => $this->sampleStaticQris(),
            'qris_merchant_name' => '',
            'email_admin' => 'stokify.app27@gmail.com',
        ])->assertSessionHas('success');

        $this->assertEquals('STOKIFY OFFICIAL', PengaturanLangganan::ambil()->qris_merchant_name);
        $this->assertNotNull($tagihan->fresh()->qris_dinamis);

        // Super Admin menolak tagihan dengan alasan -> tampil di halaman langganan admin
        $this->post(route('superadmin.langganan.tolak', $tagihan->id), [
            'catatan_admin' => 'Dana belum masuk ke mutasi rekening.',
        ])->assertSessionHas('warning');
        $this->assertEquals('ditolak', $tagihan->fresh()->status);

        $this->flushSession();
        $this->actingAs($admin);
        $this->get(route('langganan.index'))->assertOk()->assertSee('Dana belum masuk ke mutasi rekening.');

        // Super Admin mengaktifkan kios secara manual (+30 hari) -> kasir langsung bisa akses kasir lagi
        $this->flushSession();
        $this->actingAs($superAdmin);
        $this->post(route('superadmin.langganan.atur_kios', $kios->id), ['aksi' => 'tambah_30'])
            ->assertSessionHas('success');
        $this->assertFalse($kios->fresh()->isLanggananKedaluwarsa());

        $this->flushSession();
        $this->actingAs($kasir);
        $this->get(route('langganan.index'))->assertRedirect(route('kasir.index'));
    }

    public function test_tagihan_belum_dibayar_otomatis_kedaluwarsa_setelah_24_jam_dan_label_rekening_tampil(): void
    {
        Storage::fake('local');

        $pengaturan = PengaturanLangganan::ambilAtauBuat();
        $pengaturan->update([
            'qris_payload' => null,
            'qris_image_path' => null,
            'nama_bank' => 'BANK BNI',
            'nomor_rekening' => '1234567890',
            'atas_nama_rekening' => 'Owner Uji',
        ]);

        $kios = new Kios(['nama_kios' => 'Kios Uji Batas', 'status' => 'aktif']);
        $kios->tipe_langganan = 'trial';
        $kios->langganan_berakhir_pada = now('Asia/Jayapura')->addDays(5);
        $kios->save();

        $admin = User::create([
            'kios_id' => $kios->id,
            'name' => 'Admin Uji Batas',
            'username' => 'admin_batas',
            'email' => 'batas@kios.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_aktif' => true,
        ]);

        $this->actingAs($admin);
        $this->post(route('langganan.pilih_paket'), ['paket' => '1_bulan'])->assertSessionHas('success');

        $tagihan = TagihanLangganan::withoutGlobalScopes()->where('kios_id', $kios->id)->firstOrFail();

        // Saat QRIS kosong, label harus 'Transfer Rekening Bank' & tombol 'Batalkan / Ganti Paket'
        $this->get(route('langganan.index'))
            ->assertOk()
            ->assertSee('Transfer Rekening Bank')
            ->assertSee('Batalkan / Ganti Paket')
            ->assertSee('1234567890');

        // Simulasikan tagihan dibuat 25 jam lalu -> unggah bukti ditolak & status menjadi kedaluwarsa
        TagihanLangganan::withoutGlobalScopes()
            ->where('id', $tagihan->id)
            ->update(['created_at' => now('Asia/Jayapura')->subHours(25)]);

        $this->post(route('langganan.unggah_bukti', $tagihan->id), [
            'bukti_bayar' => UploadedFile::fake()->image('terlambat.png', 200, 200),
        ])->assertRedirect(route('langganan.index'))->assertSessionHas('warning');

        $this->assertEquals('kedaluwarsa', $tagihan->fresh()->status);

        // Halaman /langganan kembali menampilkan pilihan paket & badge Kedaluwarsa di riwayat
        $this->get(route('langganan.index'))
            ->assertOk()
            ->assertSee('Pilih Paket Langganan Stokify')
            ->assertSee('Kedaluwarsa');
    }
}
