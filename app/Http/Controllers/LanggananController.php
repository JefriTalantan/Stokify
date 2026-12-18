<?php

namespace App\Http\Controllers;

use App\Models\PengaturanLangganan;
use App\Models\TagihanLangganan;
use App\Services\QrisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LanggananController extends Controller
{
    /**
     * Halaman status langganan kios, pemilihan paket, pembayaran QRIS nominal otomatis, & unggah bukti.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $kios = $user->kios;

        // Kasir dari kios yang masih aktif langsung diarahkan kembali ke layar kasir
        if ($user->isKasir() && $kios && ! $kios->isLanggananKedaluwarsa()) {
            return redirect()->route('kasir.index');
        }

        $pengaturan = PengaturanLangganan::ambil();
        $paketList = $pengaturan->daftarPaket();

        $tagihanAktif = null;
        $riwayatTagihan = collect();

        try {
            TagihanLangganan::tandaiKedaluwarsaOtomatis();

            $tagihanAktif = TagihanLangganan::where('kios_id', $kios->id)
                ->whereIn('status', ['menunggu_pembayaran', 'menunggu_verifikasi'])
                ->latest('id')
                ->first();

            // Jika pengaturan QRIS baru ditambahkan Super Admin setelah tagihan dibuat, lengkapi qris_dinamis otomatis
            if ($tagihanAktif && empty($tagihanAktif->qris_dinamis) && filled($pengaturan->qris_payload)) {
                $generated = QrisService::generateDynamic($pengaturan->qris_payload, (int) $tagihanAktif->total_bayar);
                if ($generated) {
                    $tagihanAktif->update(['qris_dinamis' => $generated]);
                }
            }

            $riwayatTagihan = TagihanLangganan::where('kios_id', $kios->id)
                ->latest('id')
                ->limit(10)
                ->get();
        } catch (\Throwable $e) {
            // Aman bila migrasi belum dijalankan di server
        }

        return view('langganan.index', [
            'user' => $user,
            'kios' => $kios,
            'pengaturan' => $pengaturan,
            'paketList' => $paketList,
            'tagihanAktif' => $tagihanAktif,
            'riwayatTagihan' => $riwayatTagihan,
        ]);
    }

    /**
     * Buat tagihan baru sesuai paket yang dipilih lengkap dengan kode unik 3 digit anti-kembar & QRIS nominal terkunci.
     */
    public function pilihPaket(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin(), 403, 'Hanya pemilik atau admin kios yang dapat memilih paket langganan.');

        $validated = $request->validate([
            'paket' => ['required', 'string', 'in:1_bulan,6_bulan,1_tahun'],
        ], [
            'paket.required' => 'Silakan pilih salah satu paket langganan.',
            'paket.in' => 'Pilihan paket langganan tidak sah.',
        ]);

        $kios = $user->kios;
        $pengaturan = PengaturanLangganan::ambil();
        $paketList = $pengaturan->daftarPaket();
        $paket = $paketList[$validated['paket']];

        // Cek apakah sudah ada tagihan yang sedang menunggu verifikasi admin
        $sedangVerifikasi = TagihanLangganan::where('kios_id', $kios->id)
            ->where('status', 'menunggu_verifikasi')
            ->exists();

        if ($sedangVerifikasi) {
            return redirect()->route('langganan.index')
                ->with('warning', 'Anda memiliki pembayaran yang sedang diverifikasi Admin. Mohon tunggu proses verifikasi selesai.');
        }

        DB::transaction(function () use ($user, $kios, $pengaturan, $paket) {
            // Lepaskan kode unik dari tagihan lain yang sudah melewati batas bayar 24 jam
            TagihanLangganan::tandaiKedaluwarsaOtomatis();

            // Batalkan tagihan lama yang belum dibayar agar kode uniknya dilepas
            TagihanLangganan::where('kios_id', $kios->id)
                ->where('status', 'menunggu_pembayaran')
                ->update(['status' => 'dibatalkan']);

            // Cari kode unik 1..999 yang sedang tidak dipakai oleh tagihan aktif kios mana pun
            $terpakai = TagihanLangganan::withoutGlobalScopes()
                ->whereIn('status', ['menunggu_pembayaran', 'menunggu_verifikasi'])
                ->lockForUpdate()
                ->pluck('kode_unik')
                ->map(fn ($v) => (int) $v)
                ->all();

            $terpakaiLookup = array_flip($terpakai);
            $kandidat = [];
            for ($i = 1; $i <= 999; $i++) {
                if (! isset($terpakaiLookup[$i])) {
                    $kandidat[] = $i;
                }
            }

            $kodeUnik = ! empty($kandidat)
                ? $kandidat[random_int(0, count($kandidat) - 1)]
                : random_int(1, 999);

            $hargaDasar = (int) $paket['harga'];
            $totalBayar = $hargaDasar + $kodeUnik;
            $qrisDinamis = QrisService::generateDynamic($pengaturan->qris_payload, $totalBayar);

            $tanggalStr = now('Asia/Jayapura')->format('Ymd');
            $urutan = TagihanLangganan::withoutGlobalScopes()
                ->whereDate('created_at', now('Asia/Jayapura')->toDateString())
                ->count() + 1;
            $nomorTagihan = sprintf('INV-%s-%04d-%03d', $tanggalStr, $urutan, random_int(100, 999));

            TagihanLangganan::create([
                'kios_id' => $kios->id,
                'user_id' => $user->id,
                'nomor_tagihan' => $nomorTagihan,
                'paket' => $paket['kode'],
                'nama_paket' => $paket['nama'],
                'durasi_hari' => $paket['durasi_hari'],
                'harga_dasar' => $hargaDasar,
                'kode_unik' => $kodeUnik,
                'total_bayar' => $totalBayar,
                'qris_dinamis' => $qrisDinamis,
                'status' => 'menunggu_pembayaran',
            ]);
        });

        $adaQris = filled($pengaturan->qris_payload) || filled($pengaturan->qris_image_path);
        $instruksi = $adaQris
            ? 'Silakan selesaikan pembayaran dan unggah bukti pembayaran Anda dalam 24 jam.'
            : 'Silakan transfer ke rekening yang tertera dan unggah bukti pembayaran Anda dalam 24 jam.';

        return redirect()->route('langganan.index')
            ->with('success', "Tagihan {$paket['nama']} berhasil dibuat. {$instruksi}");
    }

    /**
     * Batalkan tagihan yang belum dibayar agar bisa ganti pilihan paket.
     */
    public function batalTagihan(Request $request, TagihanLangganan $tagihan): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() && (int) $tagihan->kios_id === (int) $user->kios_id, 403);

        if ($tagihan->status === 'menunggu_pembayaran') {
            $tagihan->update(['status' => 'dibatalkan']);
        }

        return redirect()->route('langganan.index')
            ->with('success', 'Tagihan telah dibatalkan. Anda dapat memilih paket lain kapan saja.');
    }

    /**
     * Unggah screenshot bukti bayar dengan proteksi SHA-256 anti-duplikat & kirim email ke Super Admin.
     */
    public function unggahBukti(Request $request, TagihanLangganan $tagihan): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() && (int) $tagihan->kios_id === (int) $user->kios_id, 403);

        if ($tagihan->isKedaluwarsa()) {
            if ($tagihan->status === 'menunggu_pembayaran') {
                $tagihan->update(['status' => 'kedaluwarsa']);
            }

            return redirect()->route('langganan.index')
                ->with('warning', 'Batas waktu pembayaran (24 jam) untuk tagihan ini telah habis. Silakan pilih paket kembali untuk membuat tagihan baru.');
        }

        if (! in_array($tagihan->status, ['menunggu_pembayaran', 'ditolak'], true)) {
            return redirect()->route('langganan.index')
                ->with('warning', 'Tagihan ini sudah tidak dapat diubah.');
        }

        $request->validate([
            'bukti_bayar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'bukti_bayar.required' => 'Silakan pilih foto atau screenshot bukti pembayaran terlebih dahulu.',
            'bukti_bayar.image' => 'File bukti pembayaran harus berupa gambar.',
            'bukti_bayar.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'bukti_bayar.max' => 'Ukuran gambar bukti pembayaran maksimal 4 MB.',
        ]);

        $file = $request->file('bukti_bayar');
        $hash = hash_file('sha256', $file->getRealPath());

        // Proteksi anti pakai ulang screenshot yang pernah dikirim oleh siapa pun
        $duplikat = TagihanLangganan::withoutGlobalScopes()
            ->where('bukti_hash', $hash)
            ->where('id', '!=', $tagihan->id)
            ->whereIn('status', ['menunggu_verifikasi', 'disetujui'])
            ->exists();

        if ($duplikat) {
            return back()->withErrors([
                'bukti_bayar' => 'Foto bukti pembayaran ini terdeteksi sudah pernah digunakan pada transaksi sebelumnya. Harap unggah bukti pembayaran asli yang baru.',
            ]);
        }

        // Hapus file lama bila unggah ulang dari status ditolak
        if ($tagihan->bukti_bayar && Storage::disk('local')->exists($tagihan->bukti_bayar)) {
            Storage::disk('local')->delete($tagihan->bukti_bayar);
        }

        $savedPath = $file->store('bukti-langganan', 'local');

        $tagihan->update([
            'bukti_bayar' => $savedPath,
            'bukti_hash' => $hash,
            'status' => 'menunggu_verifikasi',
            'catatan_admin' => null,
            'diunggah_pada' => now('Asia/Jayapura'),
        ]);

        // Kirim email pemberitahuan otomatis ke Super Admin (stokify.app27@gmail.com)
        $pengaturan = PengaturanLangganan::ambil();
        $emailAdmin = $pengaturan->email_admin ?: 'stokify.app27@gmail.com';
        $kios = $user->kios;
        $nominalFormat = 'Rp ' . number_format($tagihan->total_bayar, 0, ',', '.');
        $urlPanel = route('superadmin.langganan.index');

        try {
            Mail::raw(
                "Halo Super Admin Stokify,\n\n"
                . "Terdapat konfirmasi pembayaran langganan baru yang menunggu verifikasi Anda:\n\n"
                . "- No. Tagihan : {$tagihan->nomor_tagihan}\n"
                . "- Nama Kios   : {$kios->nama_kios}\n"
                . "- Pemilik     : {$user->name} ({$user->email})\n"
                . "- Paket       : {$tagihan->nama_paket} ({$tagihan->durasi_hari} Hari)\n"
                . "- Total Unik  : {$nominalFormat}\n\n"
                . "Silakan cek mutasi rekening Anda sebesar {$nominalFormat}, lalu klik Setujui di panel Super Admin:\n"
                . "{$urlPanel}\n\n"
                . "Salam,\nSistem Otomatis Stokify",
                function ($message) use ($emailAdmin, $kios, $nominalFormat) {
                    $message->to($emailAdmin)
                        ->subject("[Stokify] Konfirmasi Langganan Baru: {$kios->nama_kios} ({$nominalFormat})");
                }
            );
        } catch (\Throwable $e) {
            // Jangan gagalkan unggahan bila SMTP sedang terkendala
        }

        return redirect()->route('langganan.index')
            ->with('success', 'Bukti pembayaran berhasil dikirim! Admin sedang memverifikasi pembayaran Anda.');
    }

    /**
     * Tampilkan file gambar bukti pembayaran secara privat (hanya pemilik kios terkait atau Super Admin).
     */
    public function lihatBukti(Request $request, int $tagihanId): Response
    {
        $user = $request->user();
        $tagihan = TagihanLangganan::withoutGlobalScopes()->findOrFail($tagihanId);

        if (! $user->isSuperAdmin() && (int) $tagihan->kios_id !== (int) $user->kios_id) {
            abort(404);
        }

        if (! $tagihan->bukti_bayar || ! Storage::disk('local')->exists($tagihan->bukti_bayar)) {
            abort(404);
        }

        return Storage::disk('local')->response($tagihan->bukti_bayar);
    }

    /**
     * Tampilkan gambar QRIS statis cadangan milik Super Admin.
     */
    public function gambarQrisAdmin(): Response
    {
        $pengaturan = PengaturanLangganan::ambil();

        if (! $pengaturan->qris_image_path || ! Storage::disk('local')->exists($pengaturan->qris_image_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($pengaturan->qris_image_path);
    }
}
