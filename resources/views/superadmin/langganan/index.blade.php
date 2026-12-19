<x-layouts.admin title="Super Admin — Kelola Langganan & QRIS">
    <div class="space-y-8"
         x-data="{
             qrisPayload: @js(old('qris_payload', $pengaturan->qris_payload ?? '')),
             qrisMerchant: @js(old('qris_merchant_name', $pengaturan->qris_merchant_name ?? 'Stokify Official')),
             scanStatus: '',
             scanSuccess: false,
             ekstrakMerchantQris(raw) {
                 let pos = 0;
                 while (pos + 4 <= raw.length) {
                     const tag = raw.substring(pos, pos + 2);
                     const len = parseInt(raw.substring(pos + 2, pos + 4), 10);
                     if (isNaN(len) || pos + 4 + len > raw.length) break;
                     const val = raw.substring(pos + 4, pos + 4 + len);
                     if (tag === '59') return val.trim();
                     if (tag === '63') break;
                     pos += 4 + len;
                 }
                 return '';
             },
             async bacaFileQris(event) {
                 const file = event.target.files?.[0];
                 if (!file) return;
                 this.scanStatus = 'Membaca kode QRIS dari gambar...';
                 this.scanSuccess = false;
                 let scanner = null;
                 try {
                     if (typeof Html5Qrcode === 'undefined') {
                         this.scanStatus = 'Gambar dipilih (akan disimpan sebagai gambar QRIS).';
                         return;
                     }
                     scanner = new Html5Qrcode('qris-hidden-decoder');
                     const decoded = await scanner.scanFile(file, false);
                     if (decoded && decoded.startsWith('000201')) {
                         this.qrisPayload = decoded.trim();
                         const detectedMerchant = this.ekstrakMerchantQris(this.qrisPayload);
                         if (detectedMerchant && (!this.qrisMerchant || this.qrisMerchant === 'Stokify Official')) {
                             this.qrisMerchant = detectedMerchant;
                         }
                         this.scanSuccess = true;
                         this.scanStatus = 'Kode QRIS Nasional berhasil terbaca otomatis! Sistem siap mengunci nominal unik secara otomatis.';
                     } else {
                         this.scanStatus = 'Gambar terpilih, namun kode bukan format QRIS standar. Gambar tetap akan ditampilkan ke pelanggan.';
                     }
                 } catch (err) {
                     this.scanStatus = 'Gambar QRIS siap disimpan (pastikan gambar QRIS jelas dan tidak terpotong agar nominal otomatis aktif).';
                 } finally {
                     if (scanner) {
                         try { await scanner.clear(); } catch (e) {}
                     }
                 }
             }
         }">

        <div id="qris-hidden-decoder" class="hidden"></div>

        <!-- Header Panel Super Admin -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-200 text-slate-900 text-[10px] font-black uppercase tracking-wider mb-1">Panel Pemilik Platform</span>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Kelola Langganan & QRIS Stokify</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Verifikasi bukti pembayaran kios, atur harga paket & masa uji coba, serta unggah QRIS rekening Anda.
                </p>
            </div>
        </div>

        <!-- Kartu Ringkasan Statistik SaaS -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-semibold text-slate-500">Menunggu Verifikasi</span>
                <p class="text-2xl font-black {{ $statistik['menunggu_verifikasi'] > 0 ? 'text-amber-600' : 'text-slate-900' }} mt-1 tabular-nums">{{ $statistik['menunggu_verifikasi'] }}</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-semibold text-slate-500">Total Kios Terdaftar</span>
                <p class="text-2xl font-black text-slate-900 mt-1 tabular-nums">{{ $statistik['total_kios'] }}</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-semibold text-slate-500">Langganan Aktif</span>
                <p class="text-2xl font-black text-[#166534] mt-1 tabular-nums">{{ $statistik['kios_berbayar_aktif'] }}</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-semibold text-slate-500">Sedang Uji Coba</span>
                <p class="text-2xl font-black text-blue-700 mt-1 tabular-nums">{{ $statistik['kios_trial_aktif'] }}</p>
            </div>
            <div class="col-span-2 lg:col-span-1 bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
                <span class="text-[11px] font-semibold text-slate-500">Total Pendapatan</span>
                <p class="text-lg font-black text-[#166534] mt-1.5 tabular-nums">Rp {{ number_format($statistik['total_pendapatan'], 0, ',', '.') }}</p>
            </div>
        </div>

        <!-- 1. ANTREAN VERIFIKASI BUKTI PEMBAYARAN (PRIORITAS UTAMA) -->
        <div class="bg-white border-2 {{ $tagihanMenunggu->isNotEmpty() ? 'border-amber-400' : 'border-slate-200' }} rounded-3xl overflow-hidden shadow-xs">
            <div class="px-4 md:px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap md:flex-nowrap items-start md:items-center justify-between gap-2 md:gap-0">
                <div>
                    <h2 class="text-base font-black text-slate-900">Antrean Konfirmasi Pembayaran Masuk</h2>
                    <p class="text-xs text-slate-500">Cocokkan angka nominal unik di bawah dengan mutasi uang masuk di rekening Anda, lalu klik Setujui.</p>
                </div>
                <span class="shrink-0 px-3 py-1 rounded-full text-xs font-bold {{ $tagihanMenunggu->isNotEmpty() ? 'bg-amber-200 text-amber-950' : 'bg-slate-200 text-slate-600' }}">
                    {{ $tagihanMenunggu->count() }} Antrean
                </span>
            </div>

            @if ($tagihanMenunggu->isEmpty())
                <div class="p-8 text-center text-xs text-slate-500">
                    Belum ada bukti pembayaran baru yang menunggu konfirmasi saat ini.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($tagihanMenunggu as $tm)
                        <div class="p-4 md:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                            <div class="flex items-start gap-4">
                                <a href="{{ route('langganan.bukti', $tm->id) }}" target="_blank"
                                   class="w-20 h-20 rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 shrink-0 block group relative"
                                   title="Klik untuk memperbesar foto bukti bayar">
                                    <img src="{{ route('langganan.bukti', $tm->id) }}" alt="Bukti" class="w-full h-full object-cover group-hover:scale-105 transition">
                                </a>
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-slate-500">{{ $tm->nomor_tagihan }}</span>
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-[#166534] border border-emerald-200 text-[10px] font-bold">{{ $tm->nama_paket }} (+{{ $tm->durasi_hari }} Hari)</span>
                                    </div>
                                    <h3 class="text-base font-black text-slate-900">{{ $tm->kios?->nama_kios ?? 'Kios' }}</h3>
                                    <p class="text-xs text-slate-600">
                                        Pemilik: <strong>{{ $tm->user?->name }}</strong> ({{ $tm->user?->email }})
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        Diunggah: {{ $tm->diunggah_pada?->timezone('Asia/Jayapura')->format('d/m/Y H:i') }} WIT &bull;
                                        <a href="{{ route('langganan.bukti', $tm->id) }}" target="_blank" class="text-[#166534] font-bold underline">Buka Foto Bukti Penuh &nearr;</a>
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center gap-3 lg:shrink-0">
                                <div class="px-4 py-2.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-left sm:text-right">
                                    <span class="text-[10px] font-bold uppercase text-emerald-800 block">Cek Mutasi Masuk</span>
                                    <span class="text-xl font-black text-[#166534] tabular-nums">Rp {{ number_format($tm->total_bayar, 0, ',', '.') }}</span>
                                </div>

                                <form method="POST" action="{{ route('superadmin.langganan.setujui', $tm->id) }}" data-turbo="false">
                                    @csrf
                                    <button type="submit"
                                            class="w-full sm:w-auto min-h-[44px] md:min-h-0 px-5 py-3 rounded-xl bg-[#166534] hover:bg-[#14532D] text-white text-xs font-bold shadow-sm transition">
                                        Setujui & Aktifkan
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('superadmin.langganan.tolak', $tm->id) }}" data-turbo="false"
                                      onsubmit="const alasan = prompt('Masukkan alasan penolakan (opsional):', 'Nominal belum masuk ke mutasi rekening.'); if (alasan === null) return false; this.querySelector('[name=catatan_admin]').value = alasan;">
                                    @csrf
                                    <input type="hidden" name="catatan_admin" value="">
                                    <button type="submit"
                                            class="w-full sm:w-auto min-h-[44px] md:min-h-0 px-4 py-3 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-bold transition">
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- 2. PENGATURAN QRIS, REKENING, HARGA PAKET & DURASI TRIAL -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-xs space-y-6">
            <div class="pb-3 border-b border-slate-100">
                <h2 class="text-lg font-black text-slate-900">Pengaturan QRIS Rekening Anda & Harga Paket</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Unggah gambar QRIS Anda di bawah ini. Sistem otomatis membaca kode QRIS Anda agar setiap tagihan pelanggan memiliki <strong>nominal yang langsung terkunci otomatis</strong> saat di-scan.
                </p>
            </div>

            <form method="POST"
                  action="{{ route('superadmin.langganan.pengaturan') }}"
                  enctype="multipart/form-data"
                  data-turbo="false"
                  class="space-y-6">
                @csrf

                <!-- Baris Harga Paket & Durasi Trial -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Durasi Trial Gratis (Hari)</label>
                        <input type="number" name="hari_trial" min="1" max="90" required
                               value="{{ old('hari_trial', $pengaturan->hari_trial) }}"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-bold text-slate-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Harga Paket 1 Bulan (Rp)</label>
                        <input type="number" name="harga_1_bulan" min="1000" required
                               value="{{ old('harga_1_bulan', $pengaturan->harga_1_bulan) }}"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-bold text-slate-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534] tabular-nums" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Harga Paket 6 Bulan (Rp)</label>
                        <input type="number" name="harga_6_bulan" min="1000" required
                               value="{{ old('harga_6_bulan', $pengaturan->harga_6_bulan) }}"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-bold text-slate-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534] tabular-nums" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Harga Paket 1 Tahun (Rp)</label>
                        <input type="number" name="harga_1_tahun" min="1000" required
                               value="{{ old('harga_1_tahun', $pengaturan->harga_1_tahun) }}"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-bold text-slate-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534] tabular-nums" />
                    </div>
                </div>

                <!-- Pengaturan QRIS Otomatis -->
                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">Pengaturan QRIS Rekening Anda</h3>
                        @if ($pengaturan->qris_payload)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-[#166534]">QRIS Nominal Otomatis: AKTIF</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">QRIS Belum Diunggah</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Unggah Gambar QRIS Anda</label>
                            <input type="file" name="qris_image" accept="image/png,image/jpeg,image/jpg,image/webp"
                                   @change="bacaFileQris($event)"
                                   class="w-full bg-white text-xs text-slate-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#DCFCE7] file:text-[#166534] border border-slate-200 rounded-xl p-1.5" />
                            <p x-show="scanStatus" x-text="scanStatus"
                               :class="scanSuccess ? 'text-emerald-700 font-semibold' : 'text-slate-500'"
                               class="text-[11px] mt-1.5"></p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Merchant QRIS (Tampil di Layar Bayar)</label>
                            <input type="text" name="qris_merchant_name" x-model="qrisMerchant"
                                   placeholder="Nama usaha / pemilik rekening QRIS"
                                   class="w-full bg-white rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kode String QRIS Standar (Terisi Otomatis Saat Pilih Gambar QRIS)</label>
                        <textarea name="qris_payload" rows="2" x-model="qrisPayload"
                                  placeholder="00020101021126... (Otomatis terisi saat Anda memilih file gambar QRIS di atas)"
                                  class="w-full bg-white rounded-xl border border-slate-200 px-3.5 py-2 font-mono text-[11px] text-slate-700 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]"></textarea>
                        @error('qris_payload')
                            <p class="text-xs font-semibold text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Alternatif Rekening Bank & Email Notifikasi -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Bank (Opsional)</label>
                        <input type="text" name="nama_bank" value="{{ old('nama_bank', $pengaturan->nama_bank) }}"
                               placeholder="BCA / BRI / Mandiri"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Rekening (Opsional)</label>
                        <input type="text" inputmode="numeric" name="nomor_rekening" value="{{ old('nomor_rekening', $pengaturan->nomor_rekening) }}"
                               placeholder="Nomor rekening cadangan"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-mono text-slate-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Atas Nama Rekening (Opsional)</label>
                        <input type="text" name="atas_nama_rekening" value="{{ old('atas_nama_rekening', $pengaturan->atas_nama_rekening) }}"
                               placeholder="Nama pemilik rekening"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email Notifikasi Admin</label>
                        <input type="email" name="email_admin" required value="{{ old('email_admin', $pengaturan->email_admin) }}"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="w-full md:w-auto min-h-[44px] md:min-h-0 px-6 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532D] text-white text-xs font-bold shadow-md shadow-[#166534]/20 transition">
                        Simpan Pengaturan Langganan & QRIS
                    </button>
                </div>
            </form>
        </div>

        <!-- 3. DAFTAR SELURUH KIOS TERDAFTAR & KONTROL MASA AKTIF MANUAL -->
        <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-xs">
            <div class="px-4 md:px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-black text-slate-900">Daftar Seluruh Kios Terdaftar</h2>
                    <p class="text-xs text-slate-500">Anda juga dapat menambah atau mengatur masa aktif kios secara langsung dari tabel ini.</p>
                </div>
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Nama Kios</th>
                            <th class="px-5 py-3">Pemilik / Email</th>
                            <th class="px-5 py-3">Status Langganan</th>
                            <th class="px-5 py-3">Berakhir Pada</th>
                            <th class="px-5 py-3 text-right">Kontrol Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($daftarKios as $ks)
                            @php
                                $pemilik = $ks->users->first();
                                $ksExpired = $ks->isLanggananKedaluwarsa();
                                $ksUnlimited = $ks->isLanggananUnlimited();
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-bold text-slate-900">{{ $ks->nama_kios }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-800">{{ $pemilik?->name ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $pemilik?->email ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $ksUnlimited ? 'bg-purple-100 text-purple-800' : ($ksExpired ? 'bg-rose-100 text-rose-800' : ($ks->tipe_langganan === 'trial' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800')) }}">
                                        {{ $ks->labelStatusLangganan() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">
                                    @if ($ksUnlimited)
                                        <span class="font-semibold text-purple-800">Tanpa Batas</span>
                                    @else
                                        {{ $ks->langganan_berakhir_pada?->timezone('Asia/Jayapura')->format('d/m/Y H:i') }}
                                        <span class="text-[11px] text-slate-400 block">({{ $ks->sisaHariLangganan() }} hari)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <form method="POST" action="{{ route('superadmin.langganan.atur_kios', $ks->id) }}" data-turbo="false" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        <select name="aksi" class="rounded-lg border border-slate-200 text-[11px] py-1 pl-2 pr-6 text-slate-700 focus:border-[#166534] focus:ring-0">
                                            <option value="tambah_30">+30 Hari</option>
                                            <option value="tambah_7">+7 Hari</option>
                                            <option value="tambah_365">+1 Tahun</option>
                                            <option value="unlimited">Gratis Selamanya</option>
                                            <option value="akhiri">Kunci / Akhiri</option>
                                        </select>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-black text-white text-[11px] font-bold transition">
                                            Terapkan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Kartu Kios Khusus HP -->
            <div class="md:hidden divide-y divide-slate-100">
                @foreach ($daftarKios as $ks)
                    @php
                        $pemilik = $ks->users->first();
                        $ksExpired = $ks->isLanggananKedaluwarsa();
                        $ksUnlimited = $ks->isLanggananUnlimited();
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900 truncate">{{ $ks->nama_kios }}</h3>
                                <p class="text-xs text-slate-700 font-medium truncate mt-0.5">{{ $pemilik?->name ?? '-' }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $pemilik?->email ?? '-' }}</p>
                            </div>
                            <span class="shrink-0 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $ksUnlimited ? 'bg-purple-100 text-purple-800' : ($ksExpired ? 'bg-rose-100 text-rose-800' : ($ks->tipe_langganan === 'trial' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800')) }}">
                                {{ $ks->labelStatusLangganan() }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs bg-slate-50 border border-slate-100 rounded-xl px-3 py-2">
                            <span class="text-[11px] font-semibold text-slate-500">Berakhir Pada</span>
                            @if ($ksUnlimited)
                                <span class="font-bold text-purple-800">Tanpa Batas</span>
                            @else
                                <span class="font-semibold text-slate-800 text-right">
                                    {{ $ks->langganan_berakhir_pada?->timezone('Asia/Jayapura')->format('d/m/Y H:i') }}
                                    <span class="text-[11px] text-slate-500 font-normal">({{ $ks->sisaHariLangganan() }} hari)</span>
                                </span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('superadmin.langganan.atur_kios', $ks->id) }}" data-turbo="false" class="flex items-center gap-2">
                            @csrf
                            <select name="aksi" aria-label="Pilih aksi masa aktif {{ $ks->nama_kios }}"
                                    class="flex-1 min-h-[44px] rounded-xl border border-slate-200 text-xs px-3 text-slate-700 bg-white focus:border-[#166534] focus:ring-0">
                                <option value="tambah_30">+30 Hari</option>
                                <option value="tambah_7">+7 Hari</option>
                                <option value="tambah_365">+1 Tahun</option>
                                <option value="unlimited">Gratis Selamanya</option>
                                <option value="akhiri">Kunci / Akhiri</option>
                            </select>
                            <button type="submit" class="shrink-0 min-h-[44px] px-4 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold transition">
                                Terapkan
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 4. RIWAYAT VERIFIKASI TAGIHAN SEBELUMNYA -->
        @if ($riwayatTagihan->isNotEmpty())
            <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-xs">
                <div class="px-4 md:px-6 py-4 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Tagihan Seluruh Kios</h3>
                </div>
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3">No. Tagihan</th>
                                <th class="px-5 py-3">Kios</th>
                                <th class="px-5 py-3">Paket</th>
                                <th class="px-5 py-3">Total Unik</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($riwayatTagihan as $rt)
                                <tr>
                                    <td class="px-5 py-3 font-mono font-bold text-slate-700">{{ $rt->nomor_tagihan }}</td>
                                    <td class="px-5 py-3 font-semibold text-slate-900">{{ $rt->kios?->nama_kios ?? '-' }}</td>
                                    <td class="px-5 py-3">{{ $rt->nama_paket }}</td>
                                    <td class="px-5 py-3 font-bold tabular-nums">Rp {{ number_format($rt->total_bayar, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3">
                                        @if ($rt->status === 'disetujui')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                                        @elseif ($rt->status === 'ditolak')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Ditolak</span>
                                        @elseif ($rt->status === 'kedaluwarsa')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Kedaluwarsa</span>
                                        @elseif ($rt->status === 'dibatalkan')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Dibatalkan</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Belum Dibayar</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-slate-500">{{ $rt->created_at?->timezone('Asia/Jayapura')->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Tampilan Kartu Riwayat Tagihan Khusus HP -->
                <div class="md:hidden divide-y divide-slate-100">
                    @foreach ($riwayatTagihan as $rt)
                        <div class="p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-bold text-slate-700 truncate">{{ $rt->nomor_tagihan }}</p>
                                    <p class="text-xs font-bold text-slate-900 truncate mt-0.5">{{ $rt->kios?->nama_kios ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $rt->nama_paket }}</p>
                                </div>
                                <div class="shrink-0">
                                    @if ($rt->status === 'disetujui')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                                    @elseif ($rt->status === 'ditolak')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Ditolak</span>
                                    @elseif ($rt->status === 'kedaluwarsa')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Kedaluwarsa</span>
                                    @elseif ($rt->status === 'dibatalkan')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">Dibatalkan</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Belum Dibayar</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-slate-100">
                                <span class="text-sm font-black text-slate-900 tabular-nums">Rp {{ number_format($rt->total_bayar, 0, ',', '.') }}</span>
                                <span class="text-[11px] text-slate-500">{{ $rt->created_at?->timezone('Asia/Jayapura')->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
</x-layouts.admin>
