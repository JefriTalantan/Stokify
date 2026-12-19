@if ($user->isKasir())
<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F6F7F5]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Langganan Kios - Stokify</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|poppins:500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#F6F7F5] text-slate-800 flex items-center justify-center p-4 font-sans">
    <div class="max-w-md w-full bg-white border border-slate-200 rounded-3xl p-8 shadow-lg text-center space-y-5">
        <div class="w-16 h-16 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center mx-auto">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0110 0v4" />
            </svg>
        </div>
        <div class="space-y-2">
            <span class="inline-block px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold uppercase tracking-wider">Akses Kios Terkunci Sementara</span>
            <h1 class="text-xl font-black text-slate-900">Masa Aktif Kios Telah Berakhir</h1>
            <p class="text-xs text-slate-600 leading-relaxed">
                Masa aktif layanan untuk <strong>{{ $kios->nama_kios }}</strong> telah selesai. Seluruh data barang dan riwayat transaksi tetap tersimpan aman. Silakan hubungi <strong>Pemilik / Admin Kios</strong> untuk memperpanjang paket langganan.
            </p>
        </div>
        <form method="POST" action="{{ route('logout') }}" data-turbo="false">
            @csrf
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition">
                Keluar dari Akun Kasir
            </button>
        </form>
    </div>
</body>
</html>
@else
<x-layouts.admin title="Langganan Kios">
    <div class="max-w-5xl mx-auto space-y-6">

        <!-- Header Status Langganan Kios -->
        <div class="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    @php
                        $isExpired = $kios->isLanggananKedaluwarsa();
                        $isUnlimited = $kios->isLanggananUnlimited();
                        $sisaHari = $kios->sisaHariLangganan();
                    @endphp
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $isUnlimited ? 'bg-emerald-100 text-emerald-800' : ($isExpired ? 'bg-rose-100 text-rose-800' : ($kios->tipe_langganan === 'trial' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800')) }}">
                        {{ $kios->labelStatusLangganan() }}
                    </span>
                    <span class="text-xs text-slate-500 font-medium">{{ $kios->nama_kios }}</span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    @if ($isUnlimited)
                        Akses Penuh Tanpa Batas Waktu
                    @elseif ($isExpired)
                        Masa Aktif Kios Telah Berakhir
                    @else
                        Sisa Masa Aktif {{ $sisaHari }} Hari Lagi
                    @endif
                </h1>

                <p class="text-xs sm:text-sm text-slate-600 max-w-2xl leading-relaxed">
                    @if ($isUnlimited)
                        Akun kios Anda terdaftar dengan hak akses penuh tanpa masa kedaluwarsa.
                    @elseif ($isExpired)
                        Seluruh data barang, riwayat stok, dan transaksi penjualan kios Anda <strong>tetap tersimpan utuh</strong>. Pilih paket di bawah untuk membuka kembali akses operasional kios.
                    @else
                        Aktif hingga <strong>{{ $kios->langganan_berakhir_pada?->timezone('Asia/Jayapura')->translatedFormat('d F Y, H:i') }} WIT</strong>. Jika Anda memperpanjang lebih awal, durasi paket baru otomatis ditambahkan di atas sisa hari aktif Anda.
                    @endif
                </p>
            </div>

            @if ($user->isSuperAdmin())
                <div class="shrink-0">
                    <a href="{{ route('superadmin.langganan.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs shadow-sm transition">
                        <span>Buka Panel Super Admin</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- JIKA ADA TAGIHAN AKTIF (MENUNGGU PEMBAYARAN / MENUNGGU VERIFIKASI) -->
        @if ($tagihanAktif)
            <div class="bg-white border-2 {{ $tagihanAktif->status === 'menunggu_verifikasi' ? 'border-blue-300' : 'border-[#166534]' }} rounded-3xl p-6 sm:p-8 shadow-sm space-y-6"
                 x-data="{
                     qrPayload: @js($tagihanAktif->qris_dinamis),
                     qrDataUrl: '',
                     copiedNominal: false,
                     copiedRekening: false,
                     init() {
                         if (this.qrPayload && typeof qrcode !== 'undefined') {
                             try {
                                 const qr = qrcode(0, 'M');
                                 qr.addData(this.qrPayload);
                                 qr.make();
                                 const count = qr.getModuleCount();
                                 const cell = 6;
                                 const margin = 24;
                                 const size = count * cell + margin * 2;
                                 const canvas = document.createElement('canvas');
                                 canvas.width = size;
                                 canvas.height = size;
                                 const ctx = canvas.getContext('2d');
                                 ctx.fillStyle = '#FFFFFF';
                                 ctx.fillRect(0, 0, size, size);
                                 ctx.fillStyle = '#000000';
                                 for (let r = 0; r < count; r++) {
                                     for (let c = 0; c < count; c++) {
                                         if (qr.isDark(r, c)) {
                                             ctx.fillRect(margin + c * cell, margin + r * cell, cell, cell);
                                         }
                                     }
                                 }
                                 this.qrDataUrl = canvas.toDataURL('image/png');
                             } catch (e) {
                                 console.error(e);
                             }
                         }
                     },
                     salinAngka(val) {
                         navigator.clipboard?.writeText(String(val));
                         this.copiedNominal = true;
                         setTimeout(() => this.copiedNominal = false, 2000);
                     },
                     salinRekening(val) {
                         navigator.clipboard?.writeText(String(val));
                         this.copiedRekening = true;
                         setTimeout(() => this.copiedRekening = false, 2000);
                     }
                 }">

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-mono font-bold text-slate-500">{{ $tagihanAktif->nomor_tagihan }}</span>
                            @if ($tagihanAktif->status === 'menunggu_verifikasi')
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800">Menunggu Verifikasi Admin</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">Menunggu Pembayaran</span>
                            @endif
                        </div>
                        <h2 class="text-xl font-black text-slate-900 mt-1">{{ $tagihanAktif->nama_paket }} ({{ $tagihanAktif->durasi_hari }} Hari)</h2>
                        @if ($tagihanAktif->status === 'menunggu_pembayaran' && $tagihanAktif->created_at)
                            <p class="text-[11px] text-amber-800 mt-1">
                                Selesaikan pembayaran sebelum <strong>{{ $tagihanAktif->batasBayarPada()->timezone('Asia/Jayapura')->translatedFormat('d F Y, H:i') }} WIT</strong> (otomatis kedaluwarsa setelah 24 jam).
                            </p>
                        @endif
                    </div>

                    @if ($tagihanAktif->status === 'menunggu_pembayaran')
                        <form method="POST" action="{{ route('langganan.batal', $tagihanAktif->id) }}" data-turbo="false">
                            @csrf
                            <button type="submit" class="w-full sm:w-auto min-h-[44px] md:min-h-0 px-3.5 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-600 transition">
                                Batalkan / Ganti Paket
                            </button>
                        </form>
                    @endif
                </div>

                @if ($tagihanAktif->status === 'menunggu_verifikasi')
                    {{-- Tampilan Saat Bukti Sudah Dikirim & Sedang Dicek Admin --}}
                    <div class="bg-blue-50/80 border border-blue-200 rounded-2xl p-6 flex flex-col sm:flex-row items-center gap-6">
                        <div class="w-24 h-24 rounded-2xl overflow-hidden border border-blue-200 bg-white shrink-0 shadow-2xs">
                            <a href="{{ route('langganan.bukti', $tagihanAktif->id) }}" target="_blank" title="Lihat bukti pembayaran">
                                <img src="{{ route('langganan.bukti', $tagihanAktif->id) }}" alt="Bukti Pembayaran" class="w-full h-full object-cover">
                            </a>
                        </div>
                        <div class="space-y-2 text-center sm:text-left">
                            <h3 class="text-base font-bold text-blue-950">Bukti Pembayaran Sedang Diverifikasi Admin</h3>
                            <p class="text-xs text-blue-900/80 leading-relaxed">
                                Anda telah mengirimkan bukti pembayaran sebesar <strong>Rp {{ number_format($tagihanAktif->total_bayar, 0, ',', '.') }}</strong> pada {{ $tagihanAktif->diunggah_pada?->timezone('Asia/Jayapura')->format('d/m/Y H:i') }} WIT. Begitu disetujui Admin, akun kios Anda otomatis aktif selama <strong>+{{ $tagihanAktif->durasi_hari }} hari</strong> dan pemberitahuan dikirim ke email <strong>{{ $user->email }}</strong>.
                            </p>
                            <p class="text-[11px] text-blue-800">
                                Butuh bantuan cepat? Hubungi email resmi: <a href="mailto:{{ $pengaturan->email_admin }}" class="font-bold underline">{{ $pengaturan->email_admin }}</a>
                            </p>
                        </div>
                    </div>
                @else
                    <!-- Tampilan Pembayaran QRIS Nominal Terkunci + Form Unggah Bukti -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                        <!-- Kolom Kiri: Kartu QRIS / Rekening & Rincian Nominal Unik -->
                        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 sm:p-6 h-full flex flex-col justify-between gap-4">
                            <div class="space-y-4">
                            <div class="space-y-2 pb-3 border-b border-slate-200/80 text-xs">
                                <div class="flex justify-between text-slate-600">
                                    <span>Harga {{ $tagihanAktif->nama_paket }}</span>
                                    <span class="font-semibold text-slate-900 tabular-nums">Rp {{ number_format($tagihanAktif->harga_dasar, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between text-slate-600">
                                    <span>Kode Unik Verifikasi</span>
                                    <span class="font-semibold text-[#166534] tabular-nums">+ Rp {{ number_format($tagihanAktif->kode_unik, 0, ',', '.') }}</span>
                                </div>
                                <div class="pt-2 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-bold text-slate-800">Total Tagihan</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xl font-black text-[#166534] tabular-nums">Rp {{ number_format($tagihanAktif->total_bayar, 0, ',', '.') }}</span>
                                        <button type="button" @click="salinAngka({{ $tagihanAktif->total_bayar }})"
                                                class="min-h-[44px] min-w-[56px] md:min-h-0 md:min-w-0 px-3 md:px-2 py-1 rounded-lg bg-white border border-slate-200 text-xs md:text-[10px] font-bold text-slate-700 hover:bg-slate-100 transition">
                                            <span x-text="copiedNominal ? 'Tersalin!' : 'Salin'"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Area Gambar QRIS -->
                            @if ($tagihanAktif->qris_dinamis)
                                <div class="bg-white border border-slate-200 rounded-2xl p-5 text-center space-y-3 shadow-2xs">
                                    <div class="flex flex-wrap items-center justify-between gap-1.5 text-[11px] font-bold">
                                        <span class="text-slate-900 uppercase tracking-wider">{{ $pengaturan->qris_merchant_name ?: 'QRIS STOKIFY' }}</span>
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-[#166534]">Nominal Otomatis</span>
                                    </div>

                                    <div class="py-2 flex justify-center">
                                        <template x-if="qrDataUrl">
                                            <img :src="qrDataUrl" alt="QRIS Nominal Otomatis" class="w-56 h-56 mx-auto rounded-xl border border-slate-100 p-1">
                                        </template>
                                    </div>

                                    <p class="text-xs font-semibold text-slate-800">
                                        Scan menggunakan m-Banking, GoPay, DANA, OVO, atau ShopeePay
                                    </p>
                                    <p class="text-[11px] text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2">
                                        Nominal <strong>Rp {{ number_format($tagihanAktif->total_bayar, 0, ',', '.') }}</strong> otomatis muncul saat QRIS di-scan (tidak perlu mengetik nominal manual).
                                    </p>

                                    <template x-if="qrDataUrl">
                                        <a :href="qrDataUrl"
                                           download="QRIS-{{ $tagihanAktif->nomor_tagihan }}.png"
                                           class="inline-flex items-center justify-center gap-1.5 w-full py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                                            <span>Unduh Gambar QRIS ke Galeri</span>
                                        </a>
                                    </template>
                                </div>
                            @elseif ($pengaturan->qris_image_path)
                                <div class="bg-white border border-slate-200 rounded-2xl p-5 text-center space-y-3 shadow-2xs">
                                    <span class="text-xs font-bold text-slate-900 uppercase tracking-wider block">{{ $pengaturan->qris_merchant_name ?: 'QRIS PEMBAYARAN' }}</span>
                                    <img src="{{ route('langganan.qris_image') }}" alt="QRIS Pembayaran" class="max-w-[230px] mx-auto rounded-xl border border-slate-100">
                                    <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                                        Pastikan Anda memasukkan nominal persis <strong>Rp {{ number_format($tagihanAktif->total_bayar, 0, ',', '.') }}</strong> (termasuk 3 angka unik) saat membayar.
                                    </p>
                                </div>
                            @endif

                            @if ($pengaturan->nomor_rekening)
                                @php $adaQrisAktif = $tagihanAktif->qris_dinamis || $pengaturan->qris_image_path; @endphp
                                <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-1.5 text-xs">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                        {{ $adaQrisAktif ? 'Alternatif Transfer Rekening' : 'Transfer Rekening Bank' }}
                                    </span>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="font-bold text-slate-900">{{ $pengaturan->nama_bank }} — <span class="font-mono text-sm">{{ $pengaturan->nomor_rekening }}</span></p>
                                        <button type="button"
                                                @click="salinRekening(@js($pengaturan->nomor_rekening))"
                                                class="min-h-[44px] min-w-[56px] md:min-h-0 md:min-w-0 px-3 md:px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs md:text-[10px] font-bold text-slate-700 hover:bg-slate-100 transition">
                                            <span x-text="copiedRekening ? 'Tersalin!' : 'Salin'"></span>
                                        </button>
                                    </div>
                                    @if ($pengaturan->atas_nama_rekening)
                                        <p class="text-slate-600">a.n. {{ $pengaturan->atas_nama_rekening }}</p>
                                    @endif
                                    <p class="text-[11px] text-slate-500 pt-1">Transfer persis <strong>Rp {{ number_format($tagihanAktif->total_bayar, 0, ',', '.') }}</strong>.</p>
                                </div>
                            @endif

                            @if (! $tagihanAktif->qris_dinamis && ! $pengaturan->qris_image_path && ! $pengaturan->nomor_rekening)
                                <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-900 space-y-1.5">
                                    <p class="font-bold">Metode Pembayaran Sedang Disiapkan Admin</p>
                                    <p class="leading-relaxed">
                                        Silakan hubungi Admin melalui email resmi <a href="mailto:{{ $pengaturan->email_admin }}" class="font-bold underline">{{ $pengaturan->email_admin }}</a> dengan menyertakan nomor tagihan <strong>{{ $tagihanAktif->nomor_tagihan }}</strong>.
                                    </p>
                                </div>
                            @endif
                            </div>

                            <div class="pt-3 border-t border-slate-200/80 text-[11px] text-slate-500 leading-relaxed">
                                <strong>Penting:</strong> Pastikan nominal pembayaran persis hingga 3 angka terakhir agar verifikasi tidak tertunda.
                            </div>
                        </div>

                        <!-- Kolom Kanan: Formulir Unggah Bukti Pembayaran -->
                        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 h-full flex flex-col justify-between gap-4">
                            <div class="space-y-4">
                            <div>
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#DCFCE7] text-[#166534] text-[10px] font-bold uppercase tracking-wider mb-1">Langkah Terakhir</span>
                                <h3 class="text-base font-bold text-slate-900">Unggah Bukti Pembayaran</h3>
                                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                    Setelah berhasil membayar sebesar <strong>Rp {{ number_format($tagihanAktif->total_bayar, 0, ',', '.') }}</strong>, unggah tangkapan layar (<em>screenshot</em>) bukti transaksi di bawah ini.
                                </p>
                            </div>

                            <form method="POST"
                                  action="{{ route('langganan.unggah_bukti', $tagihanAktif->id) }}"
                                  enctype="multipart/form-data"
                                  data-turbo="false"
                                  class="space-y-4">
                                @csrf

                                <div>
                                    <label for="bukti_bayar" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Foto / Screenshot Bukti Transaksi <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="file"
                                           id="bukti_bayar"
                                           name="bukti_bayar"
                                           accept="image/png,image/jpeg,image/jpg,image/webp"
                                           required
                                           class="w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#DCFCE7] file:text-[#166534] hover:file:bg-[#bbf7d0] border border-slate-200 rounded-xl p-1.5" />
                                    <p class="text-[11px] text-slate-400 mt-1">Format JPG, PNG, atau WEBP (maks. 4 MB). Bukti transaksi harus asli dan belum pernah digunakan.</p>
                                    @error('bukti_bayar')
                                        <p class="text-xs font-semibold text-rose-600 mt-1.5">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button type="submit"
                                        class="w-full py-3 px-5 rounded-xl bg-[#166534] hover:bg-[#14532D] text-white font-bold text-xs shadow-md shadow-[#166534]/20 transition">
                                    Kirim Bukti Pembayaran
                                </button>
                            </form>
                            </div>

                            <div class="pt-3 border-t border-slate-100 text-[11px] text-slate-500 space-y-1">
                                <p><strong>Catatan Keamanan:</strong> Sistem memeriksa keunikan nominal dan keaslian file bukti pembayaran bersama mutasi rekening resmi Admin.</p>
                                <p>Pertanyaan? Kirim email ke <a href="mailto:{{ $pengaturan->email_admin }}" class="font-bold text-[#166534] hover:underline">{{ $pengaturan->email_admin }}</a></p>
                            </div>
                        </div>

                    </div>
                @endif
            </div>
        @endif

        <!-- PEMBERITAHUAN JIKA TAGIHAN TERAKHIR DITOLAK -->
        @php
            $tagihanTerakhir = $riwayatTagihan->first();
        @endphp
        @if (! $tagihanAktif && $tagihanTerakhir && $tagihanTerakhir->status === 'ditolak')
            <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:p-5 text-xs text-rose-900 space-y-1">
                <p class="font-bold text-rose-950">Tagihan Terakhir ({{ $tagihanTerakhir->nomor_tagihan }}) Belum Dapat Disetujui</p>
                <p><strong>Catatan Admin:</strong> {{ $tagihanTerakhir->catatan_admin ?: 'Bukti pembayaran tidak sesuai.' }}</p>
                <p class="text-[11px] text-rose-700 pt-0.5">Silakan pilih paket di bawah untuk membuat tagihan baru dan unggah bukti transaksi yang sah.</p>
            </div>
        @endif

        <!-- PILIHAN PAKET LANGGANAN (Tampil bila belum ada tagihan aktif & bukan akun unlimited) -->
        @if (! $tagihanAktif && ! $kios->isLanggananUnlimited())
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-black text-slate-900">Pilih Paket Langganan Stokify</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Seluruh paket membuka akses penuh ke semua menu operasional, kasir, pemindai kamera, dan laporan PDF.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach ($paketList as $kode => $pkt)
                        <div class="relative bg-white rounded-3xl p-6 flex flex-col justify-between transition shadow-xs border-2 {{ $pkt['populer'] ? 'border-[#166534] ring-4 ring-[#DCFCE7]/50' : 'border-slate-200 hover:border-[#166534]' }}">
                            @if ($pkt['populer'])
                                <span class="absolute -top-3 right-6 px-3 py-0.5 rounded-full bg-[#166534] text-white text-[10px] font-bold uppercase tracking-wider shadow-xs">
                                    Paling Diminati
                                </span>
                            @endif

                            <div class="space-y-4">
                                <div>
                                    <span class="text-xs font-bold text-[#166534] uppercase tracking-wider">{{ $pkt['label_durasi'] }}</span>
                                    <h3 class="text-xl font-black text-slate-900 mt-0.5">{{ $pkt['nama'] }}</h3>
                                    <p class="text-xs leading-5 text-slate-500 mt-1 md:min-h-[2.5rem]">{{ $pkt['deskripsi'] }}</p>
                                </div>

                                <div class="pt-3 border-t border-slate-100">
                                    <div class="flex items-baseline gap-1">
                                        <span class="text-2xl sm:text-3xl font-black text-slate-900 tabular-nums">Rp {{ number_format($pkt['harga'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="mt-2 min-h-[1.5rem] flex items-center">
                                        @if ($pkt['hemat'] && $pkt['hemat'] > 0)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-emerald-50 text-[#166534] border border-emerald-200 text-[11px] font-bold">
                                                Hemat Rp {{ number_format($pkt['hemat'], 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-[11px] text-slate-400">Sekitar Rp {{ number_format((int) round($pkt['harga'] / 30), 0, ',', '.') }} / hari</span>
                                        @endif
                                    </div>
                                </div>

                                <ul class="space-y-2 text-xs text-slate-600 pt-2">
                                    <li class="flex items-center gap-2">
                                        <span class="text-[#166534] font-bold">&#10003;</span>
                                        <span>Kasir POS, Tunai & QRIS</span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <span class="text-[#166534] font-bold">&#10003;</span>
                                        <span>Scan Barcode Kamera & Scanner</span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <span class="text-[#166534] font-bold">&#10003;</span>
                                        <span>Manajemen Stok, Shift & Laporan PDF</span>
                                    </li>
                                </ul>
                            </div>

                            <form method="POST" action="{{ route('langganan.pilih_paket') }}" data-turbo="false" class="mt-6">
                                @csrf
                                <input type="hidden" name="paket" value="{{ $kode }}">
                                <button type="submit"
                                        class="w-full py-3 px-4 rounded-xl font-bold text-xs transition {{ $pkt['populer'] ? 'bg-[#166534] hover:bg-[#14532D] text-white shadow-md shadow-[#166534]/20' : 'bg-slate-900 hover:bg-black text-white' }}">
                                    Pilih {{ $pkt['nama'] }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- RIWAYAT TAGIHAN KIOS -->
        @if ($riwayatTagihan->isNotEmpty())
            <div class="bg-white border border-slate-200/80 rounded-3xl overflow-hidden shadow-xs">
                <div class="px-4 md:px-6 py-4 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Tagihan Langganan</h3>
                </div>
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200/80">
                            <tr>
                                <th class="px-5 py-3">No. Tagihan</th>
                                <th class="px-5 py-3">Paket</th>
                                <th class="px-5 py-3">Total Unik</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($riwayatTagihan as $rw)
                                <tr>
                                    <td class="px-5 py-3.5 font-mono font-bold text-slate-800">{{ $rw->nomor_tagihan }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $rw->nama_paket }} ({{ $rw->durasi_hari }} Hari)</td>
                                    <td class="px-5 py-3.5 font-bold text-slate-900 tabular-nums">Rp {{ number_format($rw->total_bayar, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5">
                                        @if ($rw->status === 'disetujui')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                                        @elseif ($rw->status === 'menunggu_verifikasi')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Menunggu Verifikasi</span>
                                        @elseif ($rw->status === 'ditolak')
                                            <div>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Ditolak</span>
                                                @if ($rw->catatan_admin)
                                                    <p class="text-[11px] text-rose-600 mt-1">{{ $rw->catatan_admin }}</p>
                                                @endif
                                            </div>
                                        @elseif ($rw->status === 'kedaluwarsa')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Kedaluwarsa</span>
                                        @elseif ($rw->status === 'dibatalkan')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Dibatalkan</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Belum Dibayar</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-500">{{ $rw->created_at?->timezone('Asia/Jayapura')->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Tampilan Kartu Khusus HP -->
                <div class="md:hidden divide-y divide-slate-100">
                    @foreach ($riwayatTagihan as $rw)
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-bold text-slate-800 truncate">{{ $rw->nomor_tagihan }}</p>
                                    <p class="text-xs font-semibold text-slate-900 mt-0.5">{{ $rw->nama_paket }} ({{ $rw->durasi_hari }} Hari)</p>
                                </div>
                                <div class="shrink-0">
                                    @if ($rw->status === 'disetujui')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                                    @elseif ($rw->status === 'menunggu_verifikasi')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Menunggu Verifikasi</span>
                                    @elseif ($rw->status === 'ditolak')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Ditolak</span>
                                    @elseif ($rw->status === 'kedaluwarsa')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Kedaluwarsa</span>
                                    @elseif ($rw->status === 'dibatalkan')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Dibatalkan</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Belum Dibayar</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100">
                                <span class="text-sm font-black text-slate-900 tabular-nums">Rp {{ number_format($rw->total_bayar, 0, ',', '.') }}</span>
                                <span class="text-[11px] text-slate-500">{{ $rw->created_at?->timezone('Asia/Jayapura')->format('d/m/Y H:i') }}</span>
                            </div>
                            @if ($rw->status === 'ditolak' && $rw->catatan_admin)
                                <p class="text-[11px] text-rose-600 bg-rose-50 border border-rose-100 rounded-xl px-3 py-2">{{ $rw->catatan_admin }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
</x-layouts.admin>
@endif
