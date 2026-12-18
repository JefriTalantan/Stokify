<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Kios;
use App\Models\PengaturanLangganan;
use App\Models\TagihanLangganan;
use App\Services\QrisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SuperAdminLanggananController extends Controller
{
    /**
     * Pastikan hanya Super Admin (stokify.app27@gmail.com) yang boleh mengakses controller ini.
     */
    protected function pastikanSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->isSuperAdmin(), 404);
    }

    /**
     * Panel utama Super Admin: Verifikasi bukti bayar, daftar seluruh kios, dan pengaturan QRIS & harga paket.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $this->pastikanSuperAdmin($request);

        if (! Schema::hasTable('tagihan_langganan') || ! Schema::hasTable('pengaturan_langganan')) {
            return redirect()->route('admin.dashboard')
                ->with('warning', 'Tabel langganan belum tersedia di server. Silakan klik menu "Optimalkan Sistem" terlebih dahulu untuk menyinkronkan database.');
        }

        TagihanLangganan::tandaiKedaluwarsaOtomatis();

        $pengaturan = PengaturanLangganan::ambil();

        $tagihanMenunggu = TagihanLangganan::withoutGlobalScopes()
            ->with(['kios', 'user'])
            ->where('status', 'menunggu_verifikasi')
            ->orderBy('diunggah_pada', 'asc')
            ->get();

        $riwayatTagihan = TagihanLangganan::withoutGlobalScopes()
            ->with(['kios', 'user'])
            ->where('status', '!=', 'menunggu_verifikasi')
            ->latest('id')
            ->limit(25)
            ->get();

        $daftarKios = Kios::with(['users' => function ($q) {
            $q->where('role', 'admin')->orderBy('id', 'asc');
        }])
            ->latest('id')
            ->get();

        $totalPendapatan = (int) TagihanLangganan::withoutGlobalScopes()
            ->where('status', 'disetujui')
            ->sum('total_bayar');

        $statistik = [
            'total_kios' => $daftarKios->count(),
            'menunggu_verifikasi' => $tagihanMenunggu->count(),
            'kios_berbayar_aktif' => $daftarKios->filter(fn (Kios $k) => $k->tipe_langganan === 'berbayar' && ! $k->isLanggananKedaluwarsa())->count(),
            'kios_trial_aktif' => $daftarKios->filter(fn (Kios $k) => $k->tipe_langganan === 'trial' && ! $k->isLanggananKedaluwarsa())->count(),
            'kios_kedaluwarsa' => $daftarKios->filter(fn (Kios $k) => $k->isLanggananKedaluwarsa())->count(),
            'total_pendapatan' => $totalPendapatan,
        ];

        return view('superadmin.langganan.index', [
            'pengaturan' => $pengaturan,
            'tagihanMenunggu' => $tagihanMenunggu,
            'riwayatTagihan' => $riwayatTagihan,
            'daftarKios' => $daftarKios,
            'statistik' => $statistik,
        ]);
    }

    /**
     * Setujui pembayaran langganan kios (1 Klik) & perpanjang masa aktif otomatis.
     */
    public function setujui(Request $request, int $tagihanId): RedirectResponse
    {
        $this->pastikanSuperAdmin($request);

        $tagihan = TagihanLangganan::withoutGlobalScopes()
            ->with(['kios', 'user'])
            ->findOrFail($tagihanId);

        if ($tagihan->status === 'disetujui') {
            return back()->with('warning', 'Tagihan ini sudah disetujui sebelumnya.');
        }

        $kios = $tagihan->kios;
        $berakhirBaru = null;

        DB::transaction(function () use ($request, $tagihan, $kios, &$berakhirBaru) {
            $now = now('Asia/Jayapura');

            // Jika masa aktif kios saat ini masih tersisa di masa depan, tambahkan di atas sisa hari yang ada
            $titikMulai = ($kios->langganan_berakhir_pada && $kios->langganan_berakhir_pada->isFuture())
                ? $kios->langganan_berakhir_pada->copy()
                : $now->copy();

            $berakhirBaru = $titikMulai->addDays((int) $tagihan->durasi_hari);

            if ($kios->tipe_langganan !== 'unlimited') {
                $kios->tipe_langganan = 'berbayar';
                $kios->langganan_berakhir_pada = $berakhirBaru;
            }
            $kios->status = 'aktif';
            $kios->save();

            $tagihan->update([
                'status' => 'disetujui',
                'catatan_admin' => null,
                'diverifikasi_pada' => $now,
                'diverifikasi_oleh' => $request->user()->id,
            ]);
        });

        // Kirim email konfirmasi aktif ke pemilik kios
        if ($tagihan->user?->email && $berakhirBaru) {
            $tglFormat = $berakhirBaru->timezone('Asia/Jayapura')->format('d/m/Y H:i') . ' WIT';
            $urlLogin = route('login');
            try {
                Mail::raw(
                    "Halo {$tagihan->user->name},\n\n"
                    . "Pembayaran langganan Stokify untuk kios \"{$kios->nama_kios}\" ({$tagihan->nama_paket}) telah DISETUJUI!\n\n"
                    . "- No. Tagihan       : {$tagihan->nomor_tagihan}\n"
                    . "- Masa Aktif Hingga : {$tglFormat}\n\n"
                    . "Akun kios Anda sudah aktif penuh dan siap digunakan kembali:\n{$urlLogin}\n\n"
                    . "Terima kasih telah mempercayakan operasional kios Anda bersama Stokify!",
                    function ($message) use ($tagihan, $kios) {
                        $message->to($tagihan->user->email)
                            ->subject("[Stokify] Pembayaran Disetujui - Langganan {$kios->nama_kios} Aktif!");
                    }
                );
            } catch (\Throwable $e) {
                // Abaikan bila SMTP tidak aktif
            }
        }

        return redirect()->route('superadmin.langganan.index')
            ->with('success', "Pembayaran {$kios->nama_kios} ({$tagihan->nama_paket}) disetujui! Masa aktif kios otomatis diperpanjang.");
    }

    /**
     * Tolak bukti pembayaran jika uang tidak masuk ke mutasi rekening atau bukti tidak sah.
     */
    public function tolak(Request $request, int $tagihanId): RedirectResponse
    {
        $this->pastikanSuperAdmin($request);

        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:255'],
        ]);

        $tagihan = TagihanLangganan::withoutGlobalScopes()
            ->with(['kios', 'user'])
            ->findOrFail($tagihanId);

        if ($tagihan->status === 'disetujui') {
            return back()->with('error', 'Tagihan yang sudah disetujui tidak dapat ditolak.');
        }

        $alasan = trim((string) ($validated['catatan_admin'] ?? '')) ?: 'Dana belum masuk ke mutasi rekening atau bukti pembayaran tidak sesuai nominal unik.';

        $tagihan->update([
            'status' => 'ditolak',
            'catatan_admin' => $alasan,
            'diverifikasi_pada' => now('Asia/Jayapura'),
            'diverifikasi_oleh' => $request->user()->id,
        ]);

        if ($tagihan->user?->email) {
            $urlLangganan = route('langganan.index');
            try {
                Mail::raw(
                    "Halo {$tagihan->user->name},\n\n"
                    . "Mohon maaf, bukti pembayaran untuk tagihan {$tagihan->nomor_tagihan} ({$tagihan->kios?->nama_kios}) belum dapat kami setujui.\n\n"
                    . "Catatan Admin: {$alasan}\n\n"
                    . "Silakan periksa kembali dan unggah ulang bukti pembayaran yang sah di halaman berikut:\n{$urlLangganan}\n\n"
                    . "Salam,\nTim Stokify",
                    function ($message) use ($tagihan) {
                        $message->to($tagihan->user->email)
                            ->subject("[Stokify] Bukti Pembayaran Perlu Diperbaiki ({$tagihan->nomor_tagihan})");
                    }
                );
            } catch (\Throwable $e) {
            }
        }

        return redirect()->route('superadmin.langganan.index')
            ->with('warning', "Tagihan {$tagihan->nomor_tagihan} telah ditolak dengan catatan alasan.");
    }

    /**
     * Simpan pengaturan harga paket, durasi trial, QRIS (payload EMVCo & gambar), serta rekening cadangan.
     */
    public function simpanPengaturan(Request $request): RedirectResponse
    {
        $this->pastikanSuperAdmin($request);

        $validated = $request->validate([
            'hari_trial' => ['required', 'integer', 'min:1', 'max:90'],
            'harga_1_bulan' => ['required', 'integer', 'min:1000'],
            'harga_6_bulan' => ['required', 'integer', 'min:1000'],
            'harga_1_tahun' => ['required', 'integer', 'min:1000'],
            'qris_payload' => ['nullable', 'string', 'max:2000'],
            'qris_merchant_name' => ['nullable', 'string', 'max:150'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'nomor_rekening' => ['nullable', 'string', 'max:100'],
            'atas_nama_rekening' => ['nullable', 'string', 'max:150'],
            'email_admin' => ['required', 'email', 'max:150'],
        ], [
            'hari_trial.required' => 'Durasi hari trial wajib diisi.',
            'harga_1_bulan.min' => 'Harga paket minimal Rp 1.000.',
            'email_admin.email' => 'Format email admin tidak valid.',
        ]);

        $qrisPayload = filled($validated['qris_payload'] ?? null) ? trim($validated['qris_payload']) : null;
        if ($qrisPayload && ! QrisService::parseTlv($qrisPayload)) {
            return back()->withInput()->withErrors([
                'qris_payload' => 'Kode teks QRIS tidak sesuai standar QRIS Nasional (EMVCo). Pastikan Anda mengunggah gambar QRIS resmi.',
            ]);
        }

        $merchantName = trim((string) ($validated['qris_merchant_name'] ?? ''));
        if ($qrisPayload && $merchantName === '') {
            $merchantName = QrisService::extractMerchantName($qrisPayload) ?? 'Stokify Official';
        }

        $pengaturan = PengaturanLangganan::ambilAtauBuat();

        $imagePath = $pengaturan->qris_image_path;
        if ($request->hasFile('qris_image')) {
            if ($imagePath && Storage::disk('local')->exists($imagePath)) {
                Storage::disk('local')->delete($imagePath);
            }
            $imagePath = $request->file('qris_image')->store('qris-admin', 'local');
        }

        $pengaturan->update([
            'hari_trial' => (int) $validated['hari_trial'],
            'harga_1_bulan' => (int) $validated['harga_1_bulan'],
            'harga_6_bulan' => (int) $validated['harga_6_bulan'],
            'harga_1_tahun' => (int) $validated['harga_1_tahun'],
            'qris_payload' => $qrisPayload,
            'qris_image_path' => $imagePath,
            'qris_merchant_name' => $merchantName ?: 'Stokify Official',
            'nama_bank' => $validated['nama_bank'] ?? null,
            'nomor_rekening' => $validated['nomor_rekening'] ?? null,
            'atas_nama_rekening' => $validated['atas_nama_rekening'] ?? null,
            'email_admin' => strtolower(trim($validated['email_admin'])),
        ]);

        // Perbarui juga QRIS dinamis pada semua tagihan yang masih menunggu pembayaran
        if ($qrisPayload) {
            $tagihanPending = TagihanLangganan::withoutGlobalScopes()
                ->where('status', 'menunggu_pembayaran')
                ->get();

            foreach ($tagihanPending as $t) {
                $dyn = QrisService::generateDynamic($qrisPayload, (int) $t->total_bayar);
                if ($dyn) {
                    $t->update(['qris_dinamis' => $dyn]);
                }
            }
        }

        return redirect()->route('superadmin.langganan.index')
            ->with('success', 'Pengaturan harga paket & metode pembayaran QRIS berhasil disimpan!');
    }

    /**
     * Kontrol manual masa aktif kios oleh Super Admin (+7 hari, +30 hari, +365 hari, unlimited, atau akhiri).
     */
    public function aturKios(Request $request, Kios $kios): RedirectResponse
    {
        $this->pastikanSuperAdmin($request);

        $validated = $request->validate([
            'aksi' => ['required', 'string', 'in:tambah_7,tambah_30,tambah_365,unlimited,akhiri'],
        ]);

        $aksi = $validated['aksi'];
        $now = now('Asia/Jayapura');

        if ($aksi === 'unlimited') {
            $kios->tipe_langganan = 'unlimited';
            $kios->langganan_berakhir_pada = null;
        } elseif ($aksi === 'akhiri') {
            $kios->tipe_langganan = 'berbayar';
            $kios->langganan_berakhir_pada = $now->copy()->subMinute();
        } else {
            $tambahanHari = match ($aksi) {
                'tambah_7' => 7,
                'tambah_30' => 30,
                'tambah_365' => 365,
                default => 30,
            };
            $mulai = ($kios->langganan_berakhir_pada && $kios->langganan_berakhir_pada->isFuture())
                ? $kios->langganan_berakhir_pada->copy()
                : $now->copy();

            $kios->tipe_langganan = ($aksi === 'tambah_7' && $kios->tipe_langganan === 'trial') ? 'trial' : 'berbayar';
            $kios->langganan_berakhir_pada = $mulai->addDays($tambahanHari);
        }

        $kios->save();

        return redirect()->route('superadmin.langganan.index')
            ->with('success', "Masa aktif kios '{$kios->nama_kios}' berhasil diperbarui.");
    }
}
