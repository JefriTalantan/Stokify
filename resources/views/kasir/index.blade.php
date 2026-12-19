<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F6F7F5]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Mesin Kasir POS - {{ $kios->nama_kios }} - Stokify</title>

    <!-- Favicon Stokify -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Fonts: Inter & Poppins -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|poppins:500,600,700,800&display=swap" rel="stylesheet" />

    <!-- Pustaka Barcode Scanner Kamera & Generator QRIS -->
    <script src="{{ asset('vendor/html5-qrcode/html5-qrcode.min.js') }}"></script>
    <script src="{{ asset('vendor/qrcode/qrcode.min.js') }}"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@if (! $shift)
<body class="min-h-full bg-[#F6F7F5] text-gray-800 antialiased font-sans flex flex-col selection:bg-[#DCFCE7] selection:text-[#166534]">

    <!-- TOPBAR KASIR (Layar Buka Shift) -->
    <header class="bg-white border-b border-gray-200 px-3 sm:px-4 py-2.5 sm:py-3 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-2 sm:gap-3">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                @if ($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" 
                       class="min-w-[44px] min-h-[44px] md:min-w-0 md:min-h-0 inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-700 transition shrink-0"
                       title="Kembali ke Dashboard Admin">
                        <svg class="w-4 h-4 sm:w-3.5 sm:h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg>
                        <span class="hidden sm:inline">Dashboard</span>
                    </a>
                    <div class="h-6 w-px bg-gray-200 hidden sm:block shrink-0"></div>
                @endif

                <div class="hidden sm:flex w-9 h-9 rounded-lg bg-[#DCFCE7] text-[#166534] items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"/>
                        <line x1="8" y1="21" x2="16" y2="21"/>
                        <line x1="12" y1="17" x2="12" y2="21"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                        <span class="text-xs font-bold tracking-wider text-gray-900 uppercase whitespace-nowrap shrink-0">STOKIFY POS</span>
                        <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#DCFCE7] text-[#166534] truncate">
                            {{ $kios->nama_kios }}
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-500 truncate">
                        <span class="sm:hidden">{{ $kios->nama_kios }} &bull; </span>Kasir: <strong class="text-gray-900 font-semibold">{{ $user->name }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                <x-notification-lonceng role="kasir" />
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" 
                            title="Keluar dari sesi"
                            class="min-w-[44px] min-h-[44px] md:min-w-0 md:min-h-0 inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-rose-50 border border-gray-200 hover:border-rose-200 text-xs font-semibold text-gray-600 hover:text-rose-700 transition">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <polyline points="16 17 21 12 16 7" />
                            <line x1="21" y1="12" x2="9" y2="12" />
                        </svg>
                        <span class="hidden sm:inline">Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- FORM BUKA SHIFT -->
    <main class="flex-1 flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 shadow-sm"
             x-data="{
                 modalAwalRaw: '{{ old('modal_awal', '0') }}',
                 submitting: false,
                 get formattedModal() {
                     let clean = (this.modalAwalRaw + '').replace(/\D/g, '');
                     if (!clean) return '0';
                     return new Intl.NumberFormat('id-ID').format(clean);
                 },
                 onInput(e) {
                     let clean = e.target.value.replace(/\D/g, '');
                     this.modalAwalRaw = clean || '0';
                 },
                 setNominal(val) {
                     this.modalAwalRaw = val + '';
                 }
             }">

            <div class="text-center mb-6">
                <div class="w-14 h-14 rounded-2xl bg-[#DCFCE7] text-[#166534] mx-auto flex items-center justify-center mb-3">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="4" width="20" height="16" rx="2"/>
                        <path d="M7 15h0M2 10h20"/>
                    </svg>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Buka Shift Kasir</h1>
                <p class="text-xs text-gray-500 mt-1">
                    Silakan masukkan modal awal kas di laci sebelum memulai melayani penjualan.
                </p>
            </div>

            <!-- Pesan Error Validasi -->
            @if ($errors->any())
                <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <p class="flex items-center gap-1.5">
                            <span>&bull;</span>
                            <span>{{ $err }}</span>
                        </p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('kasir.shift.buka') }}" @submit="submitting = true" class="space-y-4">
                @csrf

                <div>
                    <label for="modal_display" class="block text-xs font-bold text-gray-700 mb-1.5">
                        Modal Awal di Laci Kasir (Rp) <span class="text-rose-500">*</span>
                    </label>

                    <div class="relative bg-gray-50 border border-gray-200 rounded-xl p-3.5 focus-within:border-[#166534] focus-within:ring-1 focus-within:ring-[#166534] focus-within:bg-white transition">
                        <span class="text-xs font-bold text-gray-400 block mb-1">Nominal Tunai:</span>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-xl font-bold text-gray-400">Rp</span>
                            <input type="text"
                                   inputmode="numeric"
                                   id="modal_display"
                                   autocomplete="off"
                                   autofocus
                                   x-bind:value="formattedModal"
                                   @input="onInput($event)"
                                   placeholder="0"
                                   class="w-full bg-transparent border-0 p-0 text-2xl font-bold text-gray-900 focus:ring-0 focus:outline-none tabular-nums" />
                        </div>
                    </div>

                    <!-- Input Tersembunyi (Dikirim ke Controller) -->
                    <input type="hidden" name="modal_awal" :value="modalAwalRaw" />

                    <p class="text-[11px] text-gray-400 mt-1.5">
                        Ketik 0 jika shift dimulai tanpa modal kembalian.
                    </p>
                </div>

                <!-- Tombol Cepat Nominal -->
                <div>
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-2">Pilihan Cepat:</span>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" @click="setNominal(0)" class="min-h-[44px] md:min-h-0 py-2 px-2 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-700 transition">
                            Rp 0
                        </button>
                        <button type="button" @click="setNominal(50000)" class="min-h-[44px] md:min-h-0 py-2 px-2 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-700 transition">
                            Rp 50 rb
                        </button>
                        <button type="button" @click="setNominal(100000)" class="min-h-[44px] md:min-h-0 py-2 px-2 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-700 transition">
                            Rp 100 rb
                        </button>
                        <button type="button" @click="setNominal(200000)" class="min-h-[44px] md:min-h-0 py-2 px-2 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-700 transition">
                            Rp 200 rb
                        </button>
                        <button type="button" @click="setNominal(300000)" class="min-h-[44px] md:min-h-0 py-2 px-2 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-700 transition">
                            Rp 300 rb
                        </button>
                        <button type="button" @click="setNominal(500000)" class="min-h-[44px] md:min-h-0 py-2 px-2 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-700 transition">
                            Rp 500 rb
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            :disabled="submitting"
                            class="w-full py-3 px-6 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white font-bold text-sm tracking-wide shadow-sm transition disabled:opacity-50 flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        <span x-text="submitting ? 'Membuka Shift...' : 'Mulai Shift Kasir'"></span>
                    </button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
@else
<body class="min-h-full lg:h-full bg-[#F6F7F5] text-gray-800 antialiased font-sans flex flex-col selection:bg-[#DCFCE7] selection:text-[#166534]"
      x-data="kasirPos()"
      x-init="initPos()"
      @keydown.window.f2.prevent="focusSearch()"
      @keydown.window.f9.prevent="focusBayar()">

    <!-- TOPBAR KASIR (Tema Terang Seragam) -->
    <header class="bg-white border-b border-gray-200 px-3 sm:px-4 py-2.5 sm:py-3 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-2 sm:gap-3">
            
            <!-- Info Kios & Logo -->
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                @if ($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" 
                       class="min-w-[44px] min-h-[44px] md:min-w-0 md:min-h-0 inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-700 transition shrink-0"
                       title="Kembali ke Dashboard Admin">
                        <svg class="w-4 h-4 sm:w-3.5 sm:h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg>
                        <span class="hidden sm:inline">Dashboard</span>
                    </a>
                    <div class="h-6 w-px bg-gray-200 hidden sm:block shrink-0"></div>
                @endif

                <div class="hidden sm:flex w-9 h-9 rounded-lg bg-[#DCFCE7] text-[#166534] items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"/>
                        <line x1="8" y1="21" x2="16" y2="21"/>
                        <line x1="12" y1="17" x2="12" y2="21"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                        <span class="text-xs font-bold tracking-wider text-gray-900 uppercase whitespace-nowrap shrink-0">STOKIFY POS</span>
                        <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#DCFCE7] text-[#166534] truncate">
                            {{ $kios->nama_kios }}
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-500 truncate">
                        <span class="sm:hidden">{{ $kios->nama_kios }} &bull; </span><span class="hidden sm:inline">Kasir: </span><strong class="text-gray-900 font-semibold">{{ $user->name }}</strong>
                    </p>
                </div>
            </div>

            <!-- Navigasi Kasir & Aksi (Disederhanakan & Rapi) -->
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <!-- Notifikasi Lonceng Stok Menipis -->
                <x-notification-lonceng role="kasir" />

                <!-- Indikator Shift Berjalan & Akses Riwayat (di HP tersedia di menu profil) -->
                <a href="{{ route('kasir.riwayat') }}" 
                   class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gray-50 hover:bg-gray-100 border border-gray-200 text-xs text-gray-700 transition"
                   title="Lihat Riwayat Shift Kasir">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-[11px]">Shift: <strong>{{ \Carbon\Carbon::parse($shift->waktu_buka)->timezone('Asia/Jayapura')->format('H:i') }}</strong></span>
                </a>

                <!-- Tombol Tutup Shift -->
                <a href="{{ route('kasir.shift.tutup') }}" 
                   @click="if (cart && cart.length > 0) { if (!confirm('Keranjang belanja masih memiliki ' + cart.length + ' barang yang belum disimpan. Yakin ingin menutup shift?')) { $event.preventDefault(); } }"
                   class="min-w-[44px] min-h-[44px] md:min-w-0 md:min-h-0 inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-xs font-semibold text-amber-800 transition shadow-xs"
                   title="Tutup Shift Kasir">
                    <svg class="w-4 h-4 sm:w-3.5 sm:h-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    <span class="hidden sm:inline">Tutup Shift</span>
                </a>

                <!-- Menu Pengguna Ringkas (Dropdown) -->
                <div class="relative" x-data="{ userMenuOpen: false }" @click.outside="userMenuOpen = false">
                    <button type="button" 
                            @click="userMenuOpen = !userMenuOpen" 
                            class="min-w-[44px] min-h-[44px] md:min-w-0 md:min-h-0 flex items-center justify-center gap-1 p-1.5 rounded-lg hover:bg-gray-100 border border-gray-200 text-gray-700 transition"
                            title="Menu Kasir">
                        <div class="w-6 h-6 rounded-md bg-[#DCFCE7] text-[#166534] font-bold text-xs flex items-center justify-center">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                        <svg class="w-3.5 h-3.5 text-gray-400 transition" :class="{'rotate-180': userMenuOpen}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="userMenuOpen" 
                         x-cloak 
                         x-transition 
                         class="absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded-xl shadow-lg py-1.5 z-50">
                        <div class="px-3.5 py-2 border-b border-gray-100">
                            <p class="text-xs font-bold text-gray-900 truncate">{{ $user->name }}</p>
                            <p class="text-[10px] text-gray-500 capitalize truncate">{{ $user->role }} &bull; {{ $kios->nama_kios }}</p>
                            <p class="md:hidden text-[10px] text-emerald-700 font-semibold mt-0.5 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>Shift aktif: {{ \Carbon\Carbon::parse($shift->waktu_buka)->timezone('Asia/Jayapura')->format('H:i') }}</span>
                            </p>
                        </div>

                        <a href="{{ route('kasir.riwayat') }}" class="flex items-center gap-2 px-3.5 py-2 text-xs text-gray-700 hover:bg-gray-50 transition">
                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <circle cx="12" cy="12" r="10" />
                                <polyline points="12 6 12 12 16 14" />
                            </svg>
                            <span>Riwayat Shift</span>
                        </a>

                        @if ($user->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-3.5 py-2 text-xs text-gray-700 hover:bg-gray-50 transition">
                                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                    <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                </svg>
                                <span>Dashboard Admin</span>
                            </a>
                        @endif

                        <div class="border-t border-gray-100 my-1"></div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2 px-3.5 py-2 text-xs text-rose-600 hover:bg-rose-50 transition">
                                <svg class="w-4 h-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                    <polyline points="16 17 21 12 16 7" />
                                    <line x1="21" y1="12" x2="9" y2="12" />
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </header>

    <!-- AREA KASIR UTAMA (2 KOLOM DESKTOP, 1 KOLOM MOBILE) -->
    <main class="flex-1 max-w-7xl w-full mx-auto p-3 pb-24 sm:p-5 sm:pb-24 lg:pb-5 flex flex-col min-h-0 lg:overflow-hidden">
        
        <!-- Notifikasi Error Alert Server -->
        <div x-show="errorMessage" 
             x-cloak 
             x-transition 
             class="mb-3 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="8" x2="12" y2="12" />
                    <line x1="12" y1="16" x2="12.01" y2="16" />
                </svg>
                <span x-text="errorMessage" class="font-medium"></span>
            </div>
            <button @click="errorMessage = ''" class="text-rose-500 hover:text-rose-800 font-bold text-sm px-2">&times;</button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 flex-1 min-h-0">
            
            <!-- ============================================================== -->
            <!-- KOLOM KIRI (lg:col-span-7): PENCARIAN & KATALOG BARANG         -->
            <!-- ============================================================== -->
            <div class="lg:col-span-7 flex flex-col min-h-0 bg-white border border-gray-200 rounded-xl p-4 shadow-sm overflow-hidden">
                
                <!-- Kolom Pencarian Cepat Barcode / Nama & Tombol Scan Kamera -->
                <div class="flex items-center gap-2 mb-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8" />
                                <line x1="21" y1="21" x2="16.65" y2="16.65" />
                            </svg>
                        </div>
                        <input type="text"
                               x-ref="searchInput"
                               x-model="searchQuery"
                               @input.debounce.250ms="cariProduk()"
                               @keydown.enter.prevent="handleEnterSearch()"
                               placeholder="Cari nama barang atau scan barcode..."
                               autocomplete="off"
                               class="w-full min-h-[44px] md:min-h-0 bg-gray-50 border border-gray-200 rounded-lg pl-10 pr-8 sm:pr-20 py-2.5 text-sm sm:text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:bg-white focus:border-[#166534] focus:ring-1 focus:ring-[#166534] transition" />
                        
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center gap-1.5 text-[10px] text-gray-400">
                            <span class="hidden sm:inline bg-gray-100 text-gray-600 px-1.5 py-0.5 rounded border border-gray-200 font-mono">F2</span>
                            <span x-show="loadingSearch" class="animate-spin text-[#166534]">&#9696;</span>
                        </div>
                    </div>

                    <!-- Tombol Buka Kamera Scanner Barcode -->
                    <button type="button" 
                            @click="openCameraScanner()" 
                            class="min-w-[44px] min-h-[44px] md:min-w-0 md:min-h-0 px-3 py-2.5 bg-[#DCFCE7] hover:bg-[#bbf7d0] text-[#166534] border border-[#86EFAC]/60 rounded-lg text-xs font-bold flex items-center justify-center gap-1.5 transition shrink-0 shadow-xs"
                            title="Scan Barcode Menggunakan Kamera HP / Laptop">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span class="hidden sm:inline">Scan Kamera</span>
                    </button>
                </div>

                <!-- Petunjuk Pemindai Barcode -->
                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-[11px] text-gray-500 mb-2 px-1">
                    <span>Ketuk barang atau scan barcode untuk masuk keranjang</span>
                    <span class="shrink-0" x-text="`${itemsList.length} barang ditemukan`"></span>
                </div>

                <!-- Grid Kartu Barang (Touch Friendly & Responsif) -->
                <div class="flex-1 lg:overflow-y-auto lg:pr-1 space-y-2">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        <template x-for="item in itemsList" :key="item.id">
                            <button type="button"
                                    @click="tambahKeKeranjang(item)"
                                    :disabled="item.stok <= 0"
                                    :class="item.stok <= 0 ? 'opacity-40 cursor-not-allowed bg-gray-50 border-gray-200' : 'hover:border-[#166534] hover:shadow-xs active:scale-[0.98] bg-white border-gray-200'"
                                    class="text-left p-3 rounded-xl border transition flex flex-col justify-between group h-28 relative overflow-hidden">
                                
                                <div>
                                    <div class="flex items-start justify-between gap-1">
                                        <span class="text-xs font-bold text-gray-900 line-clamp-2 leading-tight group-hover:text-[#166534]" x-text="item.nama"></span>
                                    </div>
                                    <span class="text-[10px] text-gray-400 font-mono block mt-1" x-text="item.kode"></span>
                                </div>

                                <div class="mt-2 pt-1.5 border-t border-gray-100 flex items-center justify-between">
                                    <span class="text-xs font-bold text-[#166534] tabular-nums" x-text="formatRupiah(item.harga_jual)"></span>
                                    <template x-if="item.stok <= 0">
                                        <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-rose-100 text-rose-700">Habis</span>
                                    </template>
                                    <template x-if="item.stok > 0 && item.stok <= 5">
                                        <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800" x-text="`Sisa ${item.stok}`"></span>
                                    </template>
                                    <template x-if="item.stok > 5">
                                        <span class="text-[10px] text-gray-400" x-text="`Stok ${item.stok}`"></span>
                                    </template>
                                </div>
                            </button>
                        </template>
                    </div>

                    <!-- Empty State Barang -->
                    <div x-show="itemsList.length === 0 && !loadingSearch" class="py-12 text-center text-gray-400">
                        <svg class="w-10 h-10 mx-auto text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"/>
                            <line x1="8" y1="21" x2="16" y2="21"/>
                            <line x1="12" y1="17" x2="12" y2="21"/>
                        </svg>
                        <p class="text-xs font-medium text-gray-600">Tidak ada barang yang cocok.</p>
                        <p class="text-[11px] text-gray-400 mt-0.5">Coba gunakan kata kunci atau kode barang lain.</p>
                    </div>
                </div>

            </div>

            <!-- ============================================================== -->
            <!-- KOLOM KANAN (lg:col-span-5): KERANJANG & PEMBAYARAN TUNAI      -->
            <!-- ============================================================== -->
            <div class="lg:col-span-5 flex-col min-h-0 bg-white border border-gray-200 lg:rounded-xl p-4 shadow-sm lg:overflow-hidden"
                 :class="mobileCartOpen ? 'fixed inset-0 z-40 flex pb-safe overflow-y-auto lg:static lg:inset-auto lg:z-auto lg:overflow-hidden' : 'hidden lg:flex'">
                
                <!-- Header Keranjang -->
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 shrink-0">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-[#DCFCE7] text-[#166534] flex items-center justify-center text-xs font-bold">
                            <span x-text="totalJumlahItem"></span>
                        </div>
                        <h2 class="text-sm font-bold text-gray-900 tracking-tight">Keranjang Belanja</h2>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="kosongkanKeranjang()"
                                x-show="cart.length > 0"
                                class="min-h-[44px] lg:min-h-0 px-2 lg:px-0 inline-flex items-center text-[11px] text-rose-600 hover:text-rose-800 hover:underline transition">
                            Kosongkan
                        </button>
                        
                        <!-- Mobile Close Drawer Button -->
                        <button type="button" 
                                @click="mobileCartOpen = false" 
                                class="lg:hidden min-h-[44px] px-3 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs font-bold text-gray-700 inline-flex items-center justify-center transition">
                            &times; Tutup
                        </button>
                    </div>
                </div>

                <!-- Daftar Rincian Keranjang (Scrollable) -->
                <div class="lg:flex-1 lg:overflow-y-auto py-2 space-y-2 max-h-[38vh] overflow-y-auto lg:max-h-none">
                    <template x-for="(c, idx) in cart" :key="c.id">
                        <div class="p-2.5 rounded-lg bg-gray-50 border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <h4 class="text-xs font-bold text-gray-900 truncate" x-text="c.nama"></h4>
                                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-[10px] text-gray-500 mt-0.5">
                                    <span x-text="formatRupiah(c.harga_jual)"></span>
                                    <span>&times;</span>
                                    <span class="text-gray-700 font-semibold" x-text="`${c.jumlah} ${c.satuan}`"></span>
                                    <span>=</span>
                                    <strong class="text-gray-900 tabular-nums" x-text="formatRupiah(c.jumlah * c.harga_jual)"></strong>
                                </div>
                            </div>

                            <!-- Kontrol Kuantitas Kapsul Bersih (Minus, Input Angka, Plus, Hapus) -->
                            <div class="flex items-center justify-end gap-1.5 shrink-0">
                                <div class="inline-flex items-center rounded-lg border border-gray-200 bg-white overflow-hidden shadow-2xs">
                                    <button type="button" 
                                            @click="kurangiItem(idx)"
                                            class="w-11 h-11 md:w-7 md:h-7 flex items-center justify-center text-gray-600 hover:text-gray-900 hover:bg-gray-100 active:bg-gray-200 font-bold text-base md:text-sm transition"
                                            title="Kurangi 1">
                                        &minus;
                                    </button>
                                    
                                    <input type="number" 
                                           inputmode="numeric"
                                           min="1" 
                                           :max="c.stok_tersedia"
                                           x-model.number="c.jumlah"
                                           @change="validasiJumlah(idx)"
                                           @blur="validasiJumlah(idx)"
                                           class="no-spinner w-12 md:w-11 h-11 md:h-7 text-center p-0 text-sm md:text-xs font-bold text-gray-900 border-x border-y-0 border-gray-200 focus:ring-0 focus:border-[#166534] focus:bg-emerald-50/30 select-all" 
                                           title="Ketik jumlah langsung" />

                                    <button type="button" 
                                            @click="tambahItem(idx)"
                                            :disabled="c.jumlah >= c.stok_tersedia"
                                            :class="c.jumlah >= c.stok_tersedia ? 'opacity-30 cursor-not-allowed text-gray-300' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100 active:bg-gray-200'"
                                            class="w-11 h-11 md:w-7 md:h-7 flex items-center justify-center font-bold text-base md:text-sm transition"
                                            title="Tambah 1">
                                        &#43;
                                    </button>
                                </div>

                                <button type="button" 
                                        @click="hapusItem(idx)"
                                        class="w-11 h-11 md:w-auto md:h-auto inline-flex items-center justify-center p-1.5 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition"
                                        title="Hapus dari keranjang">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </template>

                    <!-- Empty State Keranjang -->
                    <div x-show="cart.length === 0" class="py-8 text-center text-gray-400">
                        <svg class="w-8 h-8 mx-auto text-gray-300 mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <p class="text-xs">Keranjang masih kosong.</p>
                        <p class="text-[10px] text-gray-400">Pilih barang dari sisi kiri.</p>
                    </div>
                </div>

                <!-- Bagian Total, Pilihan Metode Pembayaran (Tunai/QRIS) & Kembalian -->
                <div class="pt-3 border-t border-gray-100 space-y-3">
                    
                    <!-- Display Total Belanja -->
                    <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-500">Total Tagihan</span>
                        <span class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight tabular-nums" x-text="formatRupiah(totalBelanja)"></span>
                    </div>

                    <!-- Pilihan Tab Metode Pembayaran -->
                    <div>
                        <div class="text-[10px] font-bold text-gray-600 uppercase tracking-wider mb-1.5">Metode Pembayaran</div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button"
                                    @click="setMetodeBayar('tunai')"
                                    :class="metodeBayar === 'tunai' ? 'bg-[#166534] text-white border-[#166534] shadow-xs' : 'bg-gray-50 hover:bg-gray-100 text-gray-700 border-gray-200'"
                                    class="min-h-[44px] md:min-h-0 py-2 px-3 rounded-lg border text-xs font-bold flex items-center justify-center gap-2 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <rect x="2" y="6" width="20" height="12" rx="2" />
                                    <circle cx="12" cy="12" r="2" />
                                    <path d="M6 12h.01M18 12h.01" />
                                </svg>
                                <span>Uang Tunai</span>
                            </button>

                            <button type="button"
                                    @click="setMetodeBayar('qris')"
                                    :class="metodeBayar === 'qris' ? 'bg-purple-700 text-white border-purple-700 shadow-xs' : 'bg-gray-50 hover:bg-gray-100 text-gray-700 border-gray-200'"
                                    class="min-h-[44px] md:min-h-0 py-2 px-3 rounded-lg border text-xs font-bold flex items-center justify-center gap-2 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="7" height="7" />
                                    <rect x="14" y="3" width="7" height="7" />
                                    <rect x="14" y="14" width="7" height="7" />
                                    <rect x="3" y="14" width="7" height="7" />
                                </svg>
                                <span>QRIS</span>
                            </button>
                        </div>
                    </div>

                    <!-- KONTEN: JIKA METODE TUNAI -->
                    <template x-if="metodeBayar === 'tunai'">
                        <div class="space-y-3">
                            <!-- Input Uang Diterima & Tombol Cepat -->
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <label class="font-bold text-gray-700">Uang Diterima <span class="hidden sm:inline">(F9)</span></label>
                                    <span class="hidden sm:inline text-[10px] text-gray-400 font-mono">Tekan F9 untuk fokus</span>
                                </div>

                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-gray-400">Rp</span>
                                    <input type="text"
                                           inputmode="numeric"
                                           x-ref="cashInput"
                                           x-model="uangDiterimaDisplay"
                                           @input="handleUangInput($event)"
                                           @keydown.enter.prevent="submitBayar()"
                                           placeholder="0"
                                           autocomplete="off"
                                           class="w-full min-h-[44px] md:min-h-0 bg-white border border-gray-200 rounded-lg pl-9 pr-3 py-2 text-base font-bold text-gray-900 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534] tabular-nums" />
                                </div>

                                <!-- Tombol Cepat Pecahan Uang -->
                                <div class="flex flex-wrap gap-2 md:gap-1.5 mt-2">
                                    <button type="button" 
                                            @click="setUangPas()"
                                            class="min-h-[44px] md:min-h-0 px-3 md:px-2.5 py-1.5 md:py-1 rounded-lg bg-[#DCFCE7] hover:bg-[#bbf7d0] text-xs md:text-[10px] font-bold text-[#166534] border border-[#86EFAC]/60 transition">
                                        Uang Pas
                                    </button>
                                    <button type="button" 
                                            @click="tambahUangNominal(5000)"
                                            class="min-h-[44px] md:min-h-0 px-3 md:px-2 py-1.5 md:py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs md:text-[10px] font-medium text-gray-700 border border-gray-200 transition">
                                        +5k
                                    </button>
                                    <button type="button" 
                                            @click="tambahUangNominal(10000)"
                                            class="min-h-[44px] md:min-h-0 px-3 md:px-2 py-1.5 md:py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs md:text-[10px] font-medium text-gray-700 border border-gray-200 transition">
                                        +10k
                                    </button>
                                    <button type="button" 
                                            @click="tambahUangNominal(20000)"
                                            class="min-h-[44px] md:min-h-0 px-3 md:px-2 py-1.5 md:py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs md:text-[10px] font-medium text-gray-700 border border-gray-200 transition">
                                        +20k
                                    </button>
                                    <button type="button" 
                                            @click="tambahUangNominal(50000)"
                                            class="min-h-[44px] md:min-h-0 px-3 md:px-2 py-1.5 md:py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs md:text-[10px] font-medium text-gray-700 border border-gray-200 transition">
                                        +50k
                                    </button>
                                    <button type="button" 
                                            @click="tambahUangNominal(100000)"
                                            class="min-h-[44px] md:min-h-0 px-3 md:px-2 py-1.5 md:py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs md:text-[10px] font-medium text-gray-700 border border-gray-200 transition">
                                        +100k
                                    </button>
                                </div>
                            </div>

                            <!-- Baris Kembalian / Status Kurang -->
                            <div class="p-3 rounded-xl border flex items-center justify-between"
                                 :class="uangDiterima < totalBelanja && totalBelanja > 0 ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-[#DCFCE7] border-[#86EFAC]/60 text-[#166534]'">
                                <span class="text-xs font-bold" x-text="uangDiterima < totalBelanja && totalBelanja > 0 ? 'Kurang Pembayaran' : 'Kembalian'"></span>
                                <span class="text-base font-bold tracking-tight tabular-nums" 
                                      x-text="uangDiterima < totalBelanja && totalBelanja > 0 ? formatRupiah(totalBelanja - uangDiterima) : formatRupiah(kembalian)">
                                </span>
                            </div>

                            <!-- Tombol Bayar Tunai -->
                            <button type="button"
                                    @click="submitBayar()"
                                    :disabled="isSubmitting || cart.length === 0 || uangDiterima < totalBelanja || totalBelanja <= 0"
                                    :class="(isSubmitting || cart.length === 0 || uangDiterima < totalBelanja || totalBelanja <= 0) ? 'opacity-40 cursor-not-allowed bg-gray-200 text-gray-500' : 'bg-[#166534] hover:bg-[#14532D] text-white shadow-sm'"
                                    class="w-full py-3 rounded-lg font-bold text-sm flex items-center justify-center gap-2 transition">
                                <template x-if="isSubmitting">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="animate-spin text-white">&#9696;</span>
                                        <span>Menyimpan Transaksi...</span>
                                    </span>
                                </template>
                                <template x-if="!isSubmitting">
                                    <span class="inline-flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Bayar Tunai (Enter)</span>
                                    </span>
                                </template>
                            </button>
                        </div>
                    </template>

                    <!-- KONTEN: JIKA METODE QRIS -->
                    <template x-if="metodeBayar === 'qris'">
                        <div class="space-y-3">
                            @if (! $kios->hasQris())
                                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-950 text-center space-y-2.5">
                                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 mx-auto flex items-center justify-center">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="3" width="7" height="7" />
                                            <rect x="14" y="3" width="7" height="7" />
                                            <rect x="14" y="14" width="7" height="7" />
                                            <rect x="3" y="14" width="7" height="7" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-amber-950">QRIS Kios Belum Diatur</p>
                                        <p class="text-[11px] text-amber-800/90 mt-0.5 leading-relaxed">
                                            @if ($user->isAdmin())
                                                Unggah gambar QRIS rekening kios Anda terlebih dahulu agar pembeli dapat membayar langsung ke rekening Anda.
                                            @else
                                                Minta Admin atau Pemilik Kios untuk mengunggah gambar QRIS di menu <strong>Profil Kios</strong>.
                                            @endif
                                        </p>
                                    </div>
                                    @if ($user->isAdmin())
                                        <a href="{{ route('admin.kios.index') }}#qris-kios"
                                           class="inline-flex items-center justify-center gap-1.5 w-full min-h-[44px] md:min-h-0 px-3.5 py-2 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white text-xs font-bold transition shadow-xs">
                                            <span>Atur QRIS di Profil Kios</span>
                                            <span>&rarr;</span>
                                        </a>
                                    @endif
                                </div>
                            @else
                                <div class="p-3.5 rounded-xl bg-purple-50/80 border border-purple-200 text-purple-950">
                                    <div class="flex flex-wrap items-center justify-between gap-1.5 pb-2 mb-2 border-b border-purple-200/60">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="w-2 h-2 rounded-full bg-purple-600 animate-pulse shrink-0"></span>
                                            <span class="text-xs font-bold uppercase tracking-wider text-purple-800 truncate">
                                                {{ $kios->qris_merchant_name ?: $kios->nama_kios }}
                                            </span>
                                        </div>
                                        @if ($kios->hasQrisDinamis())
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 shrink-0">Nominal Otomatis</span>
                                        @else
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800 shrink-0">Gambar Cadangan</span>
                                        @endif
                                    </div>

                                    <template x-if="totalBelanja <= 0">
                                        <div class="text-center py-5 px-2 text-xs text-purple-800/80">
                                            Tambahkan barang ke keranjang terlebih dahulu untuk menampilkan QRIS pembayaran.
                                        </div>
                                    </template>

                                    <template x-if="totalBelanja > 0">
                                        <div class="text-center py-1.5 space-y-2">
                                            <button type="button"
                                                    @click="qrisZoomOpen = true"
                                                    class="inline-block p-2 bg-white rounded-xl shadow-xs border border-purple-100 hover:border-purple-400 transition group"
                                                    title="Ketuk untuk memperbesar QRIS">
                                                <template x-if="qrisDataUrl">
                                                    <img :src="qrisDataUrl" alt="QRIS Pembayaran Nominal Otomatis" class="w-36 h-36 mx-auto rounded-lg object-contain">
                                                </template>
                                                <template x-if="!qrisDataUrl && kiosQrisImageUrl">
                                                    <img :src="kiosQrisImageUrl" alt="QRIS {{ $kios->nama_kios }}" class="w-36 h-36 mx-auto rounded-lg object-contain">
                                                </template>
                                                <span class="block text-[9px] font-bold text-purple-700 mt-1 uppercase tracking-wider group-hover:underline">
                                                    Ketuk untuk Perbesar QRIS
                                                </span>
                                            </button>

                                            @if ($kios->hasQrisDinamis())
                                                <div class="text-[11px] font-semibold text-purple-950">Nominal otomatis terkunci saat pembeli scan</div>
                                            @else
                                                <div class="text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5">
                                                    Mode gambar cadangan: pastikan pembeli mengetik nominal persis <strong x-text="formatRupiah(totalBelanja)"></strong>.
                                                </div>
                                            @endif
                                        </div>
                                    </template>

                                    <div class="pt-2 border-t border-purple-200/60 flex items-center justify-between text-xs font-bold text-purple-950">
                                        <span>Nominal Pas</span>
                                        <span class="text-base text-purple-800 tabular-nums" x-text="formatRupiah(totalBelanja)"></span>
                                    </div>
                                </div>

                                <p class="text-[11px] text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 leading-relaxed">
                                    Pastikan <strong>notifikasi uang masuk atau bukti berhasil</strong> di HP pembeli sudah sesuai sebelum menekan tombol konfirmasi di bawah.
                                </p>
                            @endif

                            <!-- Tombol Konfirmasi QRIS -->
                            <button type="button"
                                    @click="submitBayar()"
                                    :disabled="!hasKiosQris || isSubmitting || cart.length === 0 || totalBelanja <= 0"
                                    :class="(!hasKiosQris || isSubmitting || cart.length === 0 || totalBelanja <= 0) ? 'opacity-40 cursor-not-allowed bg-gray-200 text-gray-500' : 'bg-purple-700 hover:bg-purple-800 text-white shadow-sm'"
                                    class="w-full min-h-[44px] py-3 rounded-lg font-bold text-sm flex items-center justify-center gap-2 transition">
                                <template x-if="isSubmitting">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="animate-spin text-white">&#9696;</span>
                                        <span>Memproses Pembayaran QRIS...</span>
                                    </span>
                                </template>
                                <template x-if="!isSubmitting">
                                    <span class="inline-flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Konfirmasi Pembayaran QRIS Selesai</span>
                                    </span>
                                </template>
                            </button>
                        </div>
                    </template>

                </div>

            </div>

        </div>
    </main>

    <!-- MOBILE STICKY BOTTOM BAR (Tampil hanya di layar kecil < lg) -->
    <div x-show="!mobileCartOpen" class="lg:hidden fixed inset-x-0 bottom-0 z-20 bg-white border-t border-gray-200 px-3 pt-3 pb-safe flex items-center justify-between gap-3 shadow-lg">
        <div class="min-w-0">
            <span class="text-[11px] text-gray-500 block">Total (<span x-text="totalJumlahItem"></span> barang)</span>
            <span class="text-base font-bold text-gray-900 tabular-nums truncate block" x-text="formatRupiah(totalBelanja)"></span>
        </div>
        <button type="button"
                @click="mobileCartOpen = !mobileCartOpen"
                class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532D] text-white font-bold text-xs flex items-center gap-2 shadow-sm shrink-0">
            <span>Buka Keranjang</span>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
            </svg>
        </button>
    </div>

    <!-- MODAL TRANSAKSI BERHASIL (Cetak Struk & Transaksi Baru) -->
    <div x-show="showSuccessModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
        
        <div @click.outside="transaksiBaru(); mobileCartOpen = false" 
             class="w-full max-w-md bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 shadow-xl text-center space-y-5 animate-in fade-in zoom-in duration-200">
            
            <!-- Icon Checkmark -->
            <div class="w-14 h-14 rounded-full bg-[#DCFCE7] text-[#166534] flex items-center justify-center mx-auto shadow-xs">
                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>

            <div>
                <span class="text-[11px] font-bold text-[#166534] uppercase tracking-wider">Transaksi Selesai</span>
                <h3 class="text-xl font-bold text-gray-900 mt-1" x-text="lastSuccessData?.nomor"></h3>
                <p class="text-xs text-gray-500 mt-0.5" x-text="lastSuccessData?.waktu_transaksi"></p>
            </div>

            <!-- Ringkasan Angka Besar (Total, Bayar, Kembalian) -->
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-2.5 text-left text-xs">
                <div class="flex items-center justify-between text-gray-600">
                    <span>Metode Pembayaran</span>
                    <span class="font-bold uppercase px-2 py-0.5 rounded text-[10px]"
                          :class="lastSuccessData?.metode_bayar === 'qris' ? 'bg-purple-100 text-purple-800' : 'bg-emerald-100 text-emerald-800'"
                          x-text="lastSuccessData?.metode_bayar === 'qris' ? 'QRIS' : 'TUNAI'"></span>
                </div>
                <div class="flex items-center justify-between text-gray-600">
                    <span>Total Belanja</span>
                    <strong class="text-gray-900 text-sm tabular-nums" x-text="formatRupiah(lastSuccessData?.total ?? 0)"></strong>
                </div>
                <div class="flex items-center justify-between text-gray-600">
                    <span x-text="lastSuccessData?.metode_bayar === 'qris' ? 'Nominal QRIS' : 'Uang Diterima'"></span>
                    <span class="text-gray-900 tabular-nums" x-text="formatRupiah(lastSuccessData?.bayar ?? 0)"></span>
                </div>
                <div class="pt-2 border-t border-gray-200 flex items-center justify-between">
                    <span class="font-bold text-gray-700">Kembalian</span>
                    <strong class="text-xl font-bold text-[#166534] tabular-nums" x-text="formatRupiah(lastSuccessData?.kembalian ?? 0)"></strong>
                </div>
            </div>

            <!-- Tombol Cetak Struk & Transaksi Baru -->
            <div class="grid grid-cols-2 gap-3 pt-2">
                <a :href="lastSuccessData?.struk_url" 
                   target="_blank"
                   class="inline-flex items-center justify-center gap-1.5 min-h-[44px] md:min-h-0 py-2.5 rounded-lg bg-white hover:bg-gray-50 border border-gray-200 text-xs font-semibold text-gray-700 transition">
                    <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <rect x="6" y="14" width="12" height="8"></rect>
                    </svg>
                    <span>Cetak Struk</span>
                </a>

                <button type="button" 
                        @click="transaksiBaru(); mobileCartOpen = false"
                        class="min-h-[44px] md:min-h-0 py-2.5 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white text-xs font-bold transition shadow-xs">
                    Transaksi Baru &rarr;
                </button>
            </div>

        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL PEMINDAI BARCODE KAMERA (HP / WEBCAM)                    -->
    <!-- ============================================================== -->
    <div x-show="cameraScannerOpen" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-xs"
         @keydown.escape.window="closeCameraScanner()">
        
        <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden border border-gray-200 animate-in fade-in zoom-in duration-150">
            <!-- Header Modal -->
            <div class="px-5 py-3.5 bg-gray-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <h3 class="text-sm font-bold tracking-wide">Pindai Barcode Kamera</h3>
                </div>
                <button type="button" 
                        @click="closeCameraScanner()" 
                        class="p-1 rounded-lg text-gray-400 hover:text-white hover:bg-white/10 transition">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- Pesan Notifikasi Scan Terakhir -->
            <div x-show="lastScannedMessage" 
                 x-cloak
                 x-transition
                 class="px-4 py-2 bg-emerald-600 text-white text-xs font-semibold flex items-center justify-between">
                <span x-text="lastScannedMessage"></span>
                <span class="text-[10px] opacity-80">Terus scan barang lainnya</span>
            </div>

            <!-- Viewfinder Area -->
            <div class="p-4 bg-gray-950 flex flex-col items-center justify-center min-h-[300px] relative">
                <div id="pos-camera-reader" class="w-full max-w-sm rounded-xl overflow-hidden shadow-inner bg-black"></div>

                <!-- Petunjuk Garis Target -->
                <div class="mt-3 text-center text-xs text-gray-300">
                    <p class="font-medium">Arahkan kamera ke barcode kemasan barang</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Barang otomatis masuk ke keranjang belanja</p>
                </div>
            </div>

            <!-- Footer Modal -->
            <div class="p-3 bg-gray-100 border-t border-gray-200 flex items-center justify-between">
                <div class="text-[11px] text-gray-600">
                    Isi keranjang: <strong class="text-gray-900" x-text="totalJumlahItem"></strong> barang
                </div>
                <button type="button" 
                        @click="closeCameraScanner()" 
                        class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-black text-white text-xs font-bold transition">
                    Selesai & Tutup Kamera
                </button>
            </div>
        </div>
    </div>

    @if ($kios->hasQris())
        <!-- MODAL PERBESAR QRIS (AGAR MUDAH DI-SCAN PEMBELI DARI HP/LAYAR KASIR) -->
        <div x-show="qrisZoomOpen"
             x-cloak
             @keydown.escape.window="qrisZoomOpen = false"
             @click="qrisZoomOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
            <div @click.stop class="w-full max-w-sm bg-white rounded-3xl p-6 shadow-2xl text-center space-y-4">
                <div class="space-y-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $kios->hasQrisDinamis() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $kios->hasQrisDinamis() ? 'Nominal Otomatis Terkunci' : 'Periksa Nominal Pembeli' }}
                    </span>
                    <h3 class="text-base font-black text-gray-900 uppercase tracking-tight">
                        {{ $kios->qris_merchant_name ?: $kios->nama_kios }}
                    </h3>
                </div>

                <div class="p-3 bg-white border-2 border-gray-100 rounded-2xl inline-block">
                    <template x-if="qrisDataUrl">
                        <img :src="qrisDataUrl" alt="QRIS Diperbesar" class="w-64 h-64 sm:w-72 sm:h-72 mx-auto object-contain rounded-lg">
                    </template>
                    <template x-if="!qrisDataUrl && kiosQrisImageUrl">
                        <img :src="kiosQrisImageUrl" alt="QRIS {{ $kios->nama_kios }}" class="w-64 h-64 sm:w-72 sm:h-72 mx-auto object-contain rounded-lg">
                    </template>
                </div>

                <div class="p-3 rounded-2xl bg-purple-50 border border-purple-200">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-purple-700 block">Total Pembayaran</span>
                    <span class="text-2xl font-black text-purple-900 tabular-nums" x-text="formatRupiah(totalBelanja)"></span>
                </div>

                <button type="button"
                        @click="qrisZoomOpen = false"
                        class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-gray-900 hover:bg-black text-white text-xs font-bold transition">
                    Tutup Tampilan QRIS
                </button>
            </div>
        </div>
    @endif

    <!-- SCRIPT ALPINE POS LOGIC -->
    <script>
        function kasirPos() {
            return {
                searchQuery: '',
                itemsList: [],
                loadingSearch: false,
                cart: [],
                metodeBayar: 'tunai',
                uangDiterima: 0,
                uangDiterimaDisplay: '',
                isSubmitting: false,
                errorMessage: '',
                mobileCartOpen: false,
                showSuccessModal: false,
                lastSuccessData: null,
                transactionToken: '',
                storageKey: 'stokify_cart_{{ $user->id }}',
                cameraScannerOpen: false,
                html5QrCodeInstance: null,
                lastScannedMessage: '',
                lastScannedCode: '',
                lastScannedTime: 0,
                hasKiosQris: @js($kios->hasQris()),
                kiosQrisPayload: @js($kios->qris_payload ?? ''),
                kiosQrisImageUrl: @js(filled($kios->qris_image_path) ? route('kasir.qris_image', ['v' => $kios->updated_at?->timestamp]) : ''),
                qrisDataUrl: '',
                qrisLastAmount: -1,
                qrisZoomOpen: false,

                initPos() {
                    this.ensureToken();
                    this.loadCartFromStorage();
                    this.cariProduk();
                    this.refreshDynamicQris();
                    this.$nextTick(() => this.focusSearch());
                },

                crc16Ccitt(data) {
                    let crc = 0xFFFF;
                    for (let i = 0; i < data.length; i++) {
                        crc ^= (data.charCodeAt(i) << 8);
                        for (let bit = 0; bit < 8; bit++) {
                            if ((crc & 0x8000) !== 0) {
                                crc = ((crc << 1) ^ 0x1021) & 0xFFFF;
                            } else {
                                crc = (crc << 1) & 0xFFFF;
                            }
                        }
                    }
                    return crc.toString(16).toUpperCase().padStart(4, '0');
                },

                buildDynamicQris(staticPayload, amount) {
                    if (!staticPayload || amount <= 0) return null;
                    const raw = staticPayload.trim();
                    if (raw.length < 20) return null;
                    const entries = [];
                    let pos = 0;
                    let has00 = false;
                    let has58 = false;
                    while (pos + 4 <= raw.length) {
                        const tag = raw.substring(pos, pos + 2);
                        const lenStr = raw.substring(pos + 2, pos + 4);
                        if (!/^\d{2}$/.test(lenStr)) return null;
                        const len = parseInt(lenStr, 10);
                        if (pos + 4 + len > raw.length) return null;
                        const val = raw.substring(pos + 4, pos + 4 + len);
                        if (tag === '00') has00 = true;
                        if (tag === '58') has58 = true;
                        entries.push([tag, val]);
                        pos += 4 + len;
                        if (tag === '63') break;
                    }
                    if (!has00 || !has58) return null;

                    const tag00 = entries.find(([t]) => t === '00');
                    const ordered = [['00', tag00[1]], ['01', '12']];
                    const amtStr = String(Math.round(amount));
                    let inserted = false;
                    for (const [tag, val] of entries) {
                        if (tag === '00' || tag === '01' || tag === '54' || tag === '63') continue;
                        if (!inserted && tag > '54') {
                            ordered.push(['54', amtStr]);
                            inserted = true;
                        }
                        ordered.push([tag, val]);
                    }
                    if (!inserted) ordered.push(['54', amtStr]);

                    let body = '';
                    for (const [tag, val] of ordered) {
                        body += tag + String(val.length).padStart(2, '0') + val;
                    }
                    const withHeader = body + '6304';
                    return withHeader + this.crc16Ccitt(withHeader);
                },

                refreshDynamicQris() {
                    const amount = Math.round(this.totalBelanja || 0);
                    if (!this.kiosQrisPayload || amount <= 0) {
                        this.qrisDataUrl = '';
                        this.qrisLastAmount = -1;
                        return;
                    }
                    if (this.metodeBayar !== 'qris') return;
                    if (amount === this.qrisLastAmount && this.qrisDataUrl) return;
                    if (typeof qrcode === 'undefined') return;

                    const dyn = this.buildDynamicQris(this.kiosQrisPayload, amount);
                    if (!dyn) {
                        this.qrisDataUrl = '';
                        this.qrisLastAmount = -1;
                        return;
                    }
                    try {
                        const qr = qrcode(0, 'M');
                        qr.addData(dyn);
                        qr.make();
                        const count = qr.getModuleCount();
                        const cell = 6;
                        const margin = 20;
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
                        this.qrisDataUrl = canvas.toDataURL('image/png');
                        this.qrisLastAmount = amount;
                    } catch (e) {
                        this.qrisDataUrl = '';
                        this.qrisLastAmount = -1;
                    }
                },

                setMetodeBayar(m) {
                    this.metodeBayar = m;
                    if (m === 'qris') {
                        this.uangDiterima = this.totalBelanja;
                        this.uangDiterimaDisplay = this.totalBelanja.toLocaleString('id-ID');
                        this.refreshDynamicQris();
                    } else {
                        if (this.uangDiterima === this.totalBelanja) {
                            this.uangDiterima = 0;
                            this.uangDiterimaDisplay = '';
                        }
                    }
                },

                playBeep() {
                    try {
                        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = audioCtx.createOscillator();
                        const gain = audioCtx.createGain();
                        osc.connect(gain);
                        gain.connect(audioCtx.destination);
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(1400, audioCtx.currentTime);
                        gain.gain.setValueAtTime(0.25, audioCtx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.12);
                        osc.start(audioCtx.currentTime);
                        osc.stop(audioCtx.currentTime + 0.12);
                    } catch(e) {}
                },

                async openCameraScanner() {
                    this.cameraScannerOpen = true;
                    this.lastScannedMessage = '';
                    this.$nextTick(async () => {
                        try {
                            if (typeof Html5Qrcode === 'undefined') {
                                alert('Pustaka scanner kamera belum siap. Coba periksa koneksi internet atau muat ulang halaman.');
                                this.cameraScannerOpen = false;
                                return;
                            }

                            if (this.html5QrCodeInstance) {
                                try { await this.html5QrCodeInstance.stop(); } catch(e) {}
                            }

                            this.html5QrCodeInstance = new Html5Qrcode("pos-camera-reader");
                            const config = {
                                fps: 12,
                                qrbox: { width: 250, height: 180 },
                                aspectRatio: 1.333333,
                            };

                            try {
                                await this.html5QrCodeInstance.start(
                                    { facingMode: "environment" },
                                    config,
                                    (decodedText) => this.handleCameraScanResult(decodedText)
                                );
                            } catch (firstErr) {
                                // Fallback untuk webcam laptop/PC yang tidak mendukung kamera belakang (environment)
                                const cameras = await Html5Qrcode.getCameras();
                                if (cameras && cameras.length > 0) {
                                    await this.html5QrCodeInstance.start(
                                        cameras[0].id,
                                        config,
                                        (decodedText) => this.handleCameraScanResult(decodedText)
                                    );
                                } else {
                                    throw firstErr;
                                }
                            }
                        } catch(err) {
                            console.error(err);
                            const errStr = typeof err === 'string' ? err : (err?.message || '');
                            let pesan = 'Izin kamera ditolak. Klik ikon pengaturan di sebelah kiri alamat website (stokifyapp.com), lalu ubah Camera menjadi Allow / Izinkan.';
                            if (/NotFoundError|Requested device not found/i.test(errStr)) {
                                pesan = 'Kamera tidak ditemukan pada perangkat ini.';
                            } else if (/NotReadableError|TrackStartError/i.test(errStr)) {
                                pesan = 'Kamera sedang digunakan oleh aplikasi lain. Tutup aplikasi kamera lain lalu coba lagi.';
                            }
                            alert('Tidak dapat mengakses kamera: ' + pesan);
                            this.cameraScannerOpen = false;
                        }
                    });
                },

                async handleCameraScanResult(decodedText) {
                    const code = decodedText.trim();
                    if (!code) return;

                    const now = Date.now();
                    if (code === this.lastScannedCode && (now - this.lastScannedTime) < 1300) {
                        return;
                    }

                    this.lastScannedCode = code;
                    this.lastScannedTime = now;

                    const match = this.itemsList.find(i => i.kode.toLowerCase() === code.toLowerCase());
                    if (match) {
                        if (match.stok <= 0) {
                            this.lastScannedMessage = `⚠️ Stok ${match.nama} habis!`;
                            return;
                        }
                        this.playBeep();
                        this.tambahKeKeranjang(match);
                        this.lastScannedMessage = `✅ Berhasil: ${match.nama} (+1)`;
                    } else {
                        try {
                            const res = await fetch(`{{ route('kasir.barang.cari') }}?q=${encodeURIComponent(code)}`, {
                                headers: { 'Accept': 'application/json' }
                            });
                            if (res.ok) {
                                const results = await res.json();
                                const exact = results.find(r => r.kode.toLowerCase() === code.toLowerCase());
                                if (exact && exact.stok > 0) {
                                    this.playBeep();
                                    this.tambahKeKeranjang(exact);
                                    this.lastScannedMessage = `✅ Berhasil: ${exact.nama} (+1)`;
                                } else {
                                    this.lastScannedMessage = `❌ Barcode "${code}" tidak ditemukan di kios ini.`;
                                }
                            }
                        } catch(e) {
                            this.lastScannedMessage = `❌ Gagal mencari barcode "${code}".`;
                        }
                    }
                },

                async closeCameraScanner() {
                    if (this.html5QrCodeInstance) {
                        try {
                            await this.html5QrCodeInstance.stop();
                            await this.html5QrCodeInstance.clear();
                        } catch(e) {}
                        this.html5QrCodeInstance = null;
                    }
                    this.cameraScannerOpen = false;
                    this.$nextTick(() => this.focusSearch());
                },

                ensureToken() {
                    if (!this.transactionToken) {
                        this.transactionToken = (typeof crypto !== 'undefined' && crypto.randomUUID) 
                            ? crypto.randomUUID() 
                            : 'token_' + Math.random().toString(36).substring(2) + Date.now();
                    }
                },

                loadCartFromStorage() {
                    try {
                        const saved = localStorage.getItem(this.storageKey);
                        if (saved) {
                            this.cart = JSON.parse(saved);
                        }
                    } catch (e) {
                        this.cart = [];
                    }
                },

                saveCartToStorage() {
                    try {
                        localStorage.setItem(this.storageKey, JSON.stringify(this.cart));
                    } catch (e) {}
                    this.refreshDynamicQris();
                },

                focusSearch() {
                    this.$refs.searchInput?.focus();
                },

                focusBayar() {
                    this.$refs.cashInput?.focus();
                },

                async cariProduk() {
                    this.loadingSearch = true;
                    try {
                        const res = await fetch(`{{ route('kasir.barang.cari') }}?q=${encodeURIComponent(this.searchQuery)}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (res.ok) {
                            this.itemsList = await res.json();
                        }
                    } catch (err) {
                        console.error(err);
                    } finally {
                        this.loadingSearch = false;
                    }
                },

                handleEnterSearch() {
                    const query = this.searchQuery.trim().toLowerCase();
                    if (!query) return;

                    // Cari kecocokan persis pada kode barang terlebih dahulu (scanner barcode)
                    const exactCodeMatch = this.itemsList.find(i => i.kode.toLowerCase() === query);
                    if (exactCodeMatch && exactCodeMatch.stok > 0) {
                        this.tambahKeKeranjang(exactCodeMatch);
                        this.searchQuery = '';
                        this.cariProduk();
                        return;
                    }

                    // Jika ada 1 hasil yang tersedia
                    if (this.itemsList.length === 1 && this.itemsList[0].stok > 0) {
                        this.tambahKeKeranjang(this.itemsList[0]);
                        this.searchQuery = '';
                        this.cariProduk();
                    }
                },

                tambahKeKeranjang(item) {
                    if (item.stok <= 0) return;
                    this.errorMessage = '';

                    const existingIdx = this.cart.findIndex(c => c.id === item.id);
                    if (existingIdx > -1) {
                        if (this.cart[existingIdx].jumlah < item.stok) {
                            this.cart[existingIdx].jumlah++;
                        } else {
                            this.errorMessage = `Stok maksimal untuk ${item.nama} adalah ${item.stok}.`;
                        }
                    } else {
                        this.cart.push({
                            id: item.id,
                            kode: item.kode,
                            nama: item.nama,
                            satuan: item.satuan,
                            harga_jual: item.harga_jual,
                            stok_tersedia: item.stok,
                            jumlah: 1
                        });
                    }

                    this.saveCartToStorage();
                    this.ensureToken();

                    if (this.metodeBayar === 'qris') {
                        this.uangDiterima = this.totalBelanja;
                        this.uangDiterimaDisplay = this.totalBelanja > 0 ? this.totalBelanja.toLocaleString('id-ID') : '';
                    }
                },

                tambahItem(idx) {
                    if (this.cart[idx].jumlah < this.cart[idx].stok_tersedia) {
                        this.cart[idx].jumlah++;
                        this.saveCartToStorage();
                        if (this.metodeBayar === 'qris') {
                            this.uangDiterima = this.totalBelanja;
                            this.uangDiterimaDisplay = this.totalBelanja > 0 ? this.totalBelanja.toLocaleString('id-ID') : '';
                        }
                    }
                },

                kurangiItem(idx) {
                    if (this.cart[idx].jumlah > 1) {
                        this.cart[idx].jumlah--;
                    } else {
                        this.cart.splice(idx, 1);
                    }
                    this.saveCartToStorage();
                    if (this.metodeBayar === 'qris') {
                        this.uangDiterima = this.totalBelanja;
                        this.uangDiterimaDisplay = this.totalBelanja > 0 ? this.totalBelanja.toLocaleString('id-ID') : '';
                    }
                },

                validasiJumlah(idx) {
                    const item = this.cart[idx];
                    if (!item) return;
                    if (!item.jumlah || isNaN(item.jumlah) || item.jumlah < 1) {
                        item.jumlah = 1;
                    } else if (item.jumlah > item.stok_tersedia) {
                        item.jumlah = item.stok_tersedia;
                        this.errorMessage = `Stok maksimal untuk ${item.nama} adalah ${item.stok_tersedia}.`;
                    }
                    this.saveCartToStorage();
                    if (this.metodeBayar === 'qris') {
                        this.uangDiterima = this.totalBelanja;
                        this.uangDiterimaDisplay = this.totalBelanja > 0 ? this.totalBelanja.toLocaleString('id-ID') : '';
                    }
                },

                hapusItem(idx) {
                    this.cart.splice(idx, 1);
                    this.saveCartToStorage();
                    if (this.metodeBayar === 'qris') {
                        this.uangDiterima = this.totalBelanja;
                        this.uangDiterimaDisplay = this.totalBelanja > 0 ? this.totalBelanja.toLocaleString('id-ID') : '';
                    }
                },

                kosongkanKeranjang() {
                    this.cart = [];
                    this.saveCartToStorage();
                    this.errorMessage = '';
                    if (this.metodeBayar === 'qris') {
                        this.uangDiterima = 0;
                        this.uangDiterimaDisplay = '';
                    }
                },

                get totalBelanja() {
                    return this.cart.reduce((sum, item) => sum + (item.jumlah * item.harga_jual), 0);
                },

                get totalJumlahItem() {
                    return this.cart.reduce((sum, item) => sum + item.jumlah, 0);
                },

                get kembalian() {
                    return Math.max(0, this.uangDiterima - this.totalBelanja);
                },

                handleUangInput(e) {
                    const clean = e.target.value.replace(/\D/g, '');
                    this.uangDiterima = clean ? parseInt(clean, 10) : 0;
                    this.uangDiterimaDisplay = this.uangDiterima > 0 ? this.uangDiterima.toLocaleString('id-ID') : '';
                },

                setUangPas() {
                    this.uangDiterima = this.totalBelanja;
                    this.uangDiterimaDisplay = this.uangDiterima > 0 ? this.uangDiterima.toLocaleString('id-ID') : '';
                },

                tambahUangNominal(val) {
                    this.uangDiterima += val;
                    this.uangDiterimaDisplay = this.uangDiterima.toLocaleString('id-ID');
                },

                formatRupiah(num) {
                    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
                },

                async submitBayar() {
                    if (this.isSubmitting) return;
                    if (this.cart.length === 0) {
                        this.errorMessage = 'Keranjang belanja masih kosong.';
                        return;
                    }
                    if (this.totalBelanja <= 0) {
                        this.errorMessage = 'Total belanja tidak boleh 0.';
                        return;
                    }

                    if (this.metodeBayar === 'qris') {
                        if (!this.hasKiosQris) {
                            this.errorMessage = 'QRIS kios belum diatur. Silakan unggah QRIS di menu Profil Kios terlebih dahulu.';
                            return;
                        }
                        this.uangDiterima = this.totalBelanja;
                    } else if (this.uangDiterima < this.totalBelanja) {
                        this.errorMessage = 'Nominal uang yang diterima kurang dari total belanja.';
                        return;
                    }

                    this.isSubmitting = true;
                    this.errorMessage = '';

                    const payload = {
                        token: this.transactionToken,
                        bayar: this.metodeBayar === 'qris' ? this.totalBelanja : this.uangDiterima,
                        metode_bayar: this.metodeBayar,
                        items: this.cart.map(c => ({
                            barang_id: c.id,
                            jumlah: c.jumlah
                        }))
                    };

                    try {
                        const tokenCsrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const res = await fetch("{{ route('kasir.penjualan.store') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': tokenCsrf
                            },
                            body: JSON.stringify(payload)
                        });

                        const data = await res.json();

                        if (!res.ok) {
                            let msg = data.message || 'Terjadi kesalahan saat memproses transaksi.';
                            if (data.errors) {
                                const errVals = Object.values(data.errors).flat();
                                if (errVals.length > 0) msg = errVals[0];
                            }
                            this.errorMessage = msg;
                            this.cariProduk();
                        } else {
                            this.lastSuccessData = data.penjualan;
                            this.showSuccessModal = true;
                            window.dispatchEvent(new CustomEvent('notif-refresh'));
                            this.cart = [];
                            this.saveCartToStorage();
                            this.uangDiterima = 0;
                            this.uangDiterimaDisplay = '';
                            this.transactionToken = '';
                            this.ensureToken();
                            this.cariProduk();
                        }
                    } catch (err) {
                        console.error(err);
                        this.errorMessage = 'Gagal menghubungi server. Periksa koneksi Anda.';
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                transaksiBaru() {
                    this.showSuccessModal = false;
                    this.qrisZoomOpen = false;
                    this.qrisDataUrl = '';
                    this.qrisLastAmount = -1;
                    this.lastSuccessData = null;
                    this.metodeBayar = 'tunai';
                    this.ensureToken();
                    this.focusSearch();
                }
            }
        }
    </script>
</body>
</html>
@endif
