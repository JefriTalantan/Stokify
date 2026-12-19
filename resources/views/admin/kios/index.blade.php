<x-admin-layout>
    <x-slot name="header">
        <x-page-header 
            title="Profil Kios" 
            description="Kelola identitas kios Anda yang tercetak pada struk belanja, rekap shift, dan laporan resmi.">
        </x-page-header>
    </x-slot>

    <div class="space-y-6 w-full">
        <!-- Sub-Navigasi Tab: Pengaturan Kios -->
        <div class="flex items-center gap-2 border-b border-gray-200 pb-3 overflow-x-auto no-scrollbar-mobile">
            <a href="{{ route('admin.kios.index') }}" 
               class="px-4 py-2 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.kios.*') ? 'bg-[#166534] text-white shadow-xs' : 'bg-white text-gray-600 hover:text-gray-900 border border-gray-200 hover:bg-gray-50' }}">
                Profil Kios
            </a>
            <a href="{{ route('admin.kasir.index') }}" 
               class="px-4 py-2 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.kasir.*') ? 'bg-[#166534] text-white shadow-xs' : 'bg-white text-gray-600 hover:text-gray-900 border border-gray-200 hover:bg-gray-50' }}">
                Kelola Kasir
            </a>
            <a href="{{ route('admin.log.index') }}" 
               class="px-4 py-2 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.log.*') ? 'bg-[#166534] text-white shadow-xs' : 'bg-white text-gray-600 hover:text-gray-900 border border-gray-200 hover:bg-gray-50' }}">
                Log Aktivitas
            </a>
        </div>

        <x-flash-message />

        <!-- 1. Ringkasan Info Read-Only -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <!-- Tanggal Terdaftar -->
            <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-center gap-3.5 shadow-sm">
                <div class="w-10 h-10 rounded-lg bg-[#DCFCE7] flex items-center justify-center text-[#166534] shrink-0 border border-[#86EFAC]/50">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Tanggal Terdaftar</p>
                    <p class="text-sm font-bold text-gray-900 mt-0.5">
                        {{ \Carbon\Carbon::parse($kios->created_at)->timezone('Asia/Jayapura')->locale('id')->isoFormat('D MMMM Y') }}
                    </p>
                </div>
            </div>

            <!-- Jumlah Kasir Aktif -->
            <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-center gap-3.5 shadow-sm">
                <div class="w-10 h-10 rounded-lg bg-[#DCFCE7] flex items-center justify-center text-[#166534] shrink-0 border border-[#86EFAC]/50">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Kasir Aktif</p>
                    <p class="text-sm font-bold text-gray-900 mt-0.5">
                        {{ $kasirAktifCount }} <span class="text-xs font-normal text-gray-500">Petugas</span>
                    </p>
                </div>
            </div>

            <!-- Jumlah Barang Terdaftar -->
            <div class="bg-white border border-gray-200 rounded-xl p-4 flex items-center gap-3.5 shadow-sm">
                <div class="w-10 h-10 rounded-lg bg-[#DCFCE7] flex items-center justify-center text-[#166534] shrink-0 border border-[#86EFAC]/50">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Total Master Barang</p>
                    <p class="text-sm font-bold text-gray-900 mt-0.5">
                        {{ $barangCount }} <span class="text-xs font-normal text-gray-500">Barang</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- 2. Formulir Pengaturan Profil Kios -->
        <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm w-full">
            <div class="border-b border-gray-100 pb-4 mb-6">
                <h2 class="text-base font-bold text-gray-900">Identitas Kios</h2>
                <p class="text-xs text-gray-500 mt-1 teks-penjelasan">
                    Nama, alamat, dan kontak ini otomatis tercetak pada struk kasir, rekap penutupan shift, serta kop laporan dokumen resmi.
                </p>
            </div>

            <form action="{{ route('admin.kios.update') }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- Baris Nama Kios & Nomor Telepon (2 Kolom di Layar Lebar) -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Nama Kios -->
                    <div>
                        <label for="nama_kios" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">
                            Nama Kios <span class="text-rose-600">*</span>
                        </label>
                        <input type="text" 
                               id="nama_kios" 
                               name="nama_kios" 
                               value="{{ old('nama_kios', $kios->nama_kios) }}" 
                               required 
                               maxlength="100"
                               class="w-full bg-white border border-gray-300 rounded-lg px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534] transition @error('nama_kios') border-rose-500 @enderror"
                               placeholder="Nama usaha atau kios">
                        @error('nama_kios')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Nomor Telepon Kios -->
                    <div>
                        <label for="no_telepon" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">
                            Nomor Telepon / WhatsApp
                        </label>
                        <input type="text" 
                               inputmode="tel"
                               id="no_telepon" 
                               name="no_telepon" 
                               value="{{ old('no_telepon', $kios->no_telepon) }}" 
                               maxlength="20"
                               class="w-full bg-white border border-gray-300 rounded-lg px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534] transition @error('no_telepon') border-rose-500 @enderror"
                               placeholder="Nomor telepon aktif / WhatsApp">
                        @error('no_telepon')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Alamat Kios -->
                <div>
                    <label for="alamat" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">
                        Alamat Lengkap Kios
                    </label>
                    <textarea id="alamat" 
                              name="alamat" 
                              rows="3" 
                              maxlength="255"
                              class="w-full bg-white border border-gray-300 rounded-lg px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534] transition @error('alamat') border-rose-500 @enderror"
                              placeholder="Alamat lengkap lokasi kios">{{ old('alamat', $kios->alamat) }}</textarea>
                    @error('alamat')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Info Banner -->
                <div class="bg-[#DCFCE7]/40 border border-[#86EFAC]/60 rounded-lg p-3.5 flex items-start gap-3">
                    <svg class="w-4 h-4 text-[#166534] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-xs text-gray-700 leading-relaxed">
                        Perubahan informasi profil langsung berlaku seketika pada seluruh nota penjualan baru dan dokumen ekspor PDF tanpa memerlukan restart aplikasi.
                    </p>
                </div>

                <div class="flex items-center justify-end pt-2">
                    <button type="submit" 
                            class="w-full sm:w-auto min-h-[44px] md:min-h-0 px-4 py-2.5 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white font-semibold text-xs tracking-wider shadow-sm transition flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Profil Kios</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 3. Pengaturan Pembayaran QRIS Kios (Mesin Kasir POS) -->
        <div id="qris-kios"
             class="bg-white border border-gray-200 rounded-xl p-5 sm:p-6 shadow-sm w-full scroll-mt-24"
             x-data="{
                 qrisPayload: @js(old('qris_payload', $kios->qris_payload ?? '')),
                 qrisMerchant: @js(old('qris_merchant_name', $kios->qris_merchant_name ?? '')),
                 scanStatus: '',
                 scanSuccess: false,
                 scanning: false,
                 previewFileUrl: '',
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
                     if (this.previewFileUrl) {
                         try { URL.revokeObjectURL(this.previewFileUrl); } catch (e) {}
                     }
                     this.previewFileUrl = URL.createObjectURL(file);
                     // Kosongkan payload lama agar tidak tercampur dengan gambar QRIS baru
                     this.qrisPayload = '';
                     this.scanStatus = 'Membaca kode QRIS dari gambar...';
                     this.scanSuccess = false;
                     this.scanning = true;
                     let scanner = null;
                     try {
                         if (typeof Html5Qrcode === 'undefined') {
                             this.scanStatus = 'Gambar dipilih dan siap disimpan sebagai gambar QRIS cadangan.';
                             return;
                         }
                         scanner = new Html5Qrcode('kios-qris-hidden-decoder');
                         const decoded = await scanner.scanFile(file, false);
                         if (decoded && decoded.trim().startsWith('000201')) {
                             this.qrisPayload = decoded.trim();
                             const detectedMerchant = this.ekstrakMerchantQris(this.qrisPayload);
                             if (detectedMerchant) {
                                 this.qrisMerchant = detectedMerchant;
                             }
                             this.scanSuccess = true;
                             this.scanStatus = 'Kode QRIS Nasional berhasil terbaca! Nominal belanja akan otomatis terkunci saat pembeli scan di kasir.';
                         } else {
                             this.scanStatus = 'Gambar dipilih, namun tidak terdeteksi format QRIS standar. Gambar tetap dapat disimpan sebagai cadangan.';
                         }
                     } catch (err) {
                         this.scanStatus = 'Kode QRIS tidak terbaca otomatis (gambar kurang tajam/terpotong). Gambar tetap bisa disimpan sebagai cadangan — pastikan kasir cek nominal pembeli.';
                     } finally {
                         this.scanning = false;
                         if (scanner) {
                             try { await scanner.clear(); } catch (e) {}
                         }
                     }
                 }
             }">
            <div id="kios-qris-hidden-decoder" class="hidden"></div>

            <div class="border-b border-gray-100 pb-4 mb-5 flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Pembayaran QRIS Mesin Kasir (POS)</h2>
                    <p class="text-xs text-gray-500 mt-1">
                        Unggah gambar QRIS rekening kios Anda sendiri (BRI, BCA, Mandiri, GoPay Merchant, DANA Bisnis, dll.). Uang pembayaran pembeli langsung masuk ke rekening kios Anda.
                    </p>
                </div>
                <div class="shrink-0">
                    @if ($kios->hasQrisDinamis())
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-[#166534]">
                            Nominal Otomatis: Aktif
                        </span>
                    @elseif (filled($kios->qris_image_path))
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                            Mode Gambar Cadangan
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-gray-100 text-gray-600">
                            Belum Diatur
                        </span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Pratinjau QRIS Saat Ini -->
                <div class="lg:col-span-4">
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 text-center space-y-2.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 block">Pratinjau QRIS Kios</span>

                        <template x-if="previewFileUrl">
                            <img :src="previewFileUrl" alt="Pratinjau QRIS baru" class="w-44 h-44 object-contain mx-auto rounded-lg bg-white border border-gray-200 p-1.5">
                        </template>

                        <template x-if="!previewFileUrl">
                            <div>
                                @if (filled($kios->qris_image_path))
                                    <img src="{{ route('kasir.qris_image', ['v' => $kios->updated_at?->timestamp]) }}"
                                         alt="QRIS {{ $kios->nama_kios }}"
                                         class="w-44 h-44 object-contain mx-auto rounded-lg bg-white border border-gray-200 p-1.5">
                                @elseif ($kios->hasQrisDinamis())
                                    <div class="w-44 h-44 mx-auto rounded-lg bg-emerald-50 border border-emerald-200 flex flex-col items-center justify-center p-4 text-emerald-800">
                                        <svg class="w-10 h-10 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <rect x="3" y="3" width="7" height="7" />
                                            <rect x="14" y="3" width="7" height="7" />
                                            <rect x="14" y="14" width="7" height="7" />
                                            <rect x="3" y="14" width="7" height="7" />
                                        </svg>
                                        <span class="text-xs font-bold">Kode QRIS Aktif</span>
                                        <span class="text-[10px] text-emerald-700 mt-0.5">QR dibuat otomatis di kasir</span>
                                    </div>
                                @else
                                    <div class="w-44 h-44 mx-auto rounded-lg bg-white border border-dashed border-gray-300 flex flex-col items-center justify-center p-4 text-gray-400">
                                        <svg class="w-9 h-9 mb-2 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                            <rect x="3" y="3" width="7" height="7" />
                                            <rect x="14" y="3" width="7" height="7" />
                                            <rect x="14" y="14" width="7" height="7" />
                                            <rect x="3" y="14" width="7" height="7" />
                                        </svg>
                                        <span class="text-[11px] font-semibold text-gray-500">Belum ada QRIS</span>
                                    </div>
                                @endif
                            </div>
                        </template>

                        <p class="text-xs font-bold text-gray-800 truncate" x-text="qrisMerchant || @js($kios->qris_merchant_name ?: $kios->nama_kios)"></p>
                        <p class="text-[11px] text-gray-500 leading-relaxed">
                            Hanya <strong>Admin Kios</strong> yang dapat mengubah QRIS. Setiap perubahan tercatat di Log Aktivitas.
                        </p>
                    </div>
                </div>

                <!-- Formulir Unggah & Pengaturan -->
                <div class="lg:col-span-8 space-y-4">
                    <form action="{{ route('admin.kios.qris.update') }}" method="POST" enctype="multipart/form-data" data-turbo="false" class="space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="qris_image" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">
                                    Unggah Gambar QRIS Kios
                                </label>
                                <input type="file"
                                       id="qris_image"
                                       name="qris_image"
                                       accept="image/png,image/jpeg,image/jpg,image/webp"
                                       @change="bacaFileQris($event)"
                                       class="w-full min-h-[44px] md:min-h-0 bg-white text-xs text-gray-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#DCFCE7] file:text-[#166534] border border-gray-300 rounded-lg p-1.5" />
                                <p class="text-[11px] text-gray-500 mt-1">Format JPG, PNG, atau WEBP (maks. 4 MB). Gunakan gambar tajam agar nominal otomatis aktif.</p>
                                @error('qris_image')
                                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="qris_merchant_name" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">
                                    Nama Merchant QRIS
                                </label>
                                <input type="text"
                                       id="qris_merchant_name"
                                       name="qris_merchant_name"
                                       x-model="qrisMerchant"
                                       maxlength="150"
                                       placeholder="Terisi otomatis atau nama kios"
                                       class="w-full min-h-[44px] md:min-h-0 bg-white border border-gray-300 rounded-lg px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534] transition" />
                                <p class="text-[11px] text-gray-500 mt-1">Ditampilkan di atas kode QRIS pada layar Mesin Kasir POS.</p>
                                @error('qris_merchant_name')
                                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <p x-show="scanStatus"
                           x-cloak
                           x-text="scanStatus"
                           :class="scanSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800'"
                           class="text-xs font-medium border rounded-lg px-3.5 py-2.5 leading-relaxed"></p>

                        <div>
                            <label for="qris_payload" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5">
                                Kode String QRIS (Otomatis Terisi Saat Unggah Gambar)
                            </label>
                            <textarea id="qris_payload"
                                      name="qris_payload"
                                      rows="2"
                                      x-model="qrisPayload"
                                      placeholder="00020101021126... (otomatis terisi saat memilih gambar QRIS yang jelas)"
                                      class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3.5 py-2 font-mono text-[11px] text-gray-700 focus:bg-white focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534] transition @error('qris_payload') border-rose-500 @enderror"></textarea>
                            @error('qris_payload')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1">
                            <button type="submit"
                                    :disabled="scanning"
                                    class="w-full sm:w-auto min-h-[44px] md:min-h-0 px-5 py-2.5 rounded-lg bg-[#166534] hover:bg-[#14532D] disabled:opacity-50 text-white font-semibold text-xs tracking-wider shadow-sm transition inline-flex items-center justify-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span x-text="scanning ? 'Membaca QRIS...' : 'Simpan QRIS Kios'"></span>
                            </button>
                        </div>
                    </form>

                    @if ($kios->hasQris())
                        <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <p class="text-[11px] text-gray-500">Ingin menonaktifkan pembayaran QRIS sementara di kasir?</p>
                            <form action="{{ route('admin.kios.qris.destroy') }}" method="POST" data-turbo="false"
                                  onsubmit="return confirm('Yakin ingin menghapus QRIS kios ini? Metode pembayaran QRIS di Mesin Kasir POS akan dinonaktifkan sampai Anda mengunggah ulang.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="w-full sm:w-auto min-h-[44px] md:min-h-0 px-3.5 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-semibold transition">
                                    Hapus QRIS Kios
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
