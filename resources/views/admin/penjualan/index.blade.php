<x-layouts.admin title="Riwayat Penjualan">
    <div class="space-y-6" x-data="{ filterSheetOpen: false }">

        <!-- Sub-Navigasi Tab: Penjualan & Shift -->
        <div class="flex items-center gap-2 border-b border-gray-200 pb-3 overflow-x-auto no-scrollbar-mobile">
            <a href="{{ route('admin.penjualan.index') }}" 
               class="px-4 py-2 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.penjualan.*') ? 'bg-[#166534] text-white shadow-xs' : 'bg-white text-gray-600 hover:text-gray-900 border border-gray-200 hover:bg-gray-50' }}">
                Riwayat Penjualan
            </a>
            <a href="{{ route('admin.shift.index') }}" 
               class="px-4 py-2 rounded-lg text-xs font-bold transition {{ request()->routeIs('admin.shift.*') ? 'bg-[#166534] text-white shadow-xs' : 'bg-white text-gray-600 hover:text-gray-900 border border-gray-200 hover:bg-gray-50' }}">
                Rekap Shift Kasir
            </a>
        </div>

        <!-- Header Halaman & Aksi Kasir -->
        <x-page-header 
            title="Riwayat Penjualan" 
            description="Daftar seluruh transaksi penjualan kasir kios {{ auth()->user()->kios->nama_kios }}.">
            <a href="{{ route('kasir.index') }}" 
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#166534] hover:bg-[#14532D] text-white text-xs font-semibold shadow-xs transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buka Layar Kasir</span>
            </a>
        </x-page-header>

        <!-- 3 Kartu Ringkasan Metrik (Sesuai Filter & Status Selesai) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-stretch">
            <!-- Total Omzet -->
            <div class="bg-white border border-gray-200 rounded-xl p-5 flex flex-col justify-between hover:border-gray-300 transition shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500">Total Omzet Penjualan</span>
                    <div class="w-8 h-8 rounded-lg bg-[#DCFCE7] text-[#166534] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold text-gray-900 tracking-tight tabular-nums">
                        Rp {{ number_format($totalOmzet, 0, ',', '.') }}
                    </h3>
                </div>
                <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                    <span>Nilai bruto transaksi selesai</span>
                    <span class="text-[11px] text-[#166534] font-semibold">Omzet</span>
                </div>
            </div>

            <!-- Total Transaksi -->
            <div class="bg-white border border-gray-200 rounded-xl p-5 flex flex-col justify-between hover:border-gray-300 transition shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500">Jumlah Transaksi Selesai</span>
                    <div class="w-8 h-8 rounded-lg bg-[#DCFCE7] text-[#166534] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold text-gray-900 tracking-tight tabular-nums">
                        {{ number_format($totalTransaksi) }} Transaksi
                    </h3>
                </div>
                <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                    <span>Sesuai rentang filter aktif</span>
                    <span class="text-[11px] text-[#166534] font-semibold">Terselesaikan</span>
                </div>
            </div>

            <!-- Total Laba Kotor -->
            <div class="bg-white border border-gray-200 rounded-xl p-5 flex flex-col justify-between hover:border-gray-300 transition shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500">Laba Kotor</span>
                    <div class="w-8 h-8 rounded-lg bg-[#DCFCE7] text-[#166534] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-3">
                    <h3 class="text-2xl font-bold text-gray-900 tracking-tight tabular-nums">
                        Rp {{ number_format($totalLabaKotor, 0, ',', '.') }}
                    </h3>
                </div>
                <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                    <span>Omzet dikurangi HPP modal</span>
                    <span class="text-[11px] text-[#166534] font-semibold">Margin Kotor</span>
                </div>
            </div>
        </div>

        <!-- FORM FILTER DESKTOP/TABLET (Tetap Utuh) -->
        <div class="hidden md:block bg-white border border-gray-200 rounded-xl p-4 sm:p-5 shadow-sm">
            <form method="GET" action="{{ route('admin.penjualan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
                
                <!-- Cari Nomor Nota -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nomor Nota</label>
                    <input type="text" 
                           name="nomor" 
                           value="{{ $searchNomor }}" 
                           placeholder="Cari nomor nota..." 
                           class="w-full bg-white border border-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900 placeholder-gray-400 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                </div>

                <!-- Tanggal Mulai -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Mulai</label>
                    <input type="date" 
                           name="tanggal_mulai" 
                           value="{{ $tanggalMulai }}" 
                           class="w-full bg-white border border-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                </div>

                <!-- Tanggal Selesai -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Selesai</label>
                    <input type="date" 
                           name="tanggal_selesai" 
                           value="{{ $tanggalSelesai }}" 
                           class="w-full bg-white border border-gray-200 rounded-lg px-3 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                </div>

                <!-- Pilih Kasir -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Petugas Kasir</label>
                    <select name="kasir_id" class="w-full bg-white border border-gray-200 rounded-lg pl-3.5 pr-9 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534] cursor-pointer">
                        <option value="">Semua Kasir</option>
                        @foreach ($kasirOptions as $k)
                            <option value="{{ $k->id }}" {{ (string)$kasirId === (string)$k->id ? 'selected' : '' }}>
                                {{ $k->name }} ({{ $k->role }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Status (Kolom Penuh Mandiri Agar Tidak Terpotong) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full bg-white border border-gray-200 rounded-lg pl-3.5 pr-9 py-2 text-xs text-gray-900 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534] cursor-pointer">
                        <option value="">Semua Status</option>
                        <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        <option value="dibatalkan" {{ $status === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex items-center gap-2">
                    <button type="submit" 
                            class="flex-1 py-2 px-3.5 bg-[#166534] hover:bg-[#14532D] text-white rounded-lg text-xs font-semibold shadow-xs transition text-center">
                        Terapkan
                    </button>
                    @if ($searchNomor || $kasirId || $status || $tanggalMulai || $tanggalSelesai)
                        <a href="{{ route('admin.penjualan.index') }}" 
                           title="Atur Ulang Filter"
                           class="py-2 px-3 bg-white hover:bg-gray-50 text-gray-600 hover:text-gray-900 rounded-lg border border-gray-200 text-xs font-semibold transition text-center shrink-0">
                            Reset
                        </a>
                    @endif
                </div>

            </form>
        </div>

        <!-- BAR PENCARIAN MENEMPEL & TOMBOL FILTER (KHUSUS HP < md) -->
        @php
            $penjualanFilterCount = (int) filled($tanggalMulai) + (int) filled($tanggalSelesai) + (int) filled($kasirId) + (int) filled($status);
        @endphp
        <div class="md:hidden sticky top-16 z-20 -mx-4 sm:-mx-6 px-4 sm:px-6 py-2.5 bg-[#F6F7F5]/95 backdrop-blur-xs border-b border-gray-200/80">
            <div class="flex items-center gap-2">
                <form method="GET" action="{{ route('admin.penjualan.index') }}" class="flex-1 relative">
                    @if ($tanggalMulai) <input type="hidden" name="tanggal_mulai" value="{{ $tanggalMulai }}"> @endif
                    @if ($tanggalSelesai) <input type="hidden" name="tanggal_selesai" value="{{ $tanggalSelesai }}"> @endif
                    @if ($kasirId) <input type="hidden" name="kasir_id" value="{{ $kasirId }}"> @endif
                    @if ($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
                    <input type="text"
                           name="nomor"
                           value="{{ $searchNomor }}"
                           placeholder="Cari nomor nota..."
                           class="w-full min-h-[44px] bg-white border border-gray-200 rounded-xl pl-10 pr-4 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:border-[#166534] focus:ring-1 focus:ring-[#166534] shadow-2xs" />
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </div>
                </form>
                <button type="button"
                        @click="filterSheetOpen = true"
                        class="min-h-[44px] px-3.5 rounded-xl border bg-white text-xs font-bold inline-flex items-center gap-1.5 shadow-2xs shrink-0 {{ $penjualanFilterCount > 0 ? 'border-[#166534] text-[#166534] bg-[#DCFCE7]/30' : 'border-gray-200 text-gray-700' }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Filter</span>
                    @if ($penjualanFilterCount > 0)
                        <span class="w-5 h-5 rounded-full bg-[#166534] text-white text-[10px] inline-flex items-center justify-center">{{ $penjualanFilterCount }}</span>
                    @endif
                </button>
            </div>
        </div>

        <!-- BOTTOM SHEET FILTER PENJUALAN (KHUSUS HP < md) -->
        <div x-show="filterSheetOpen" x-cloak class="md:hidden fixed inset-0 z-50 flex items-end">
            <div @click="filterSheetOpen = false" x-transition.opacity class="fixed inset-0 bg-black/50 backdrop-blur-xs"></div>
            <div x-show="filterSheetOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="translate-y-full"
                 x-transition:enter-end="translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="translate-y-0"
                 x-transition:leave-end="translate-y-full"
                 class="relative w-full bg-white rounded-t-3xl p-5 pb-safe shadow-2xl space-y-4 max-h-[85vh] overflow-y-auto">
                <div class="w-10 h-1 bg-gray-200 rounded-full mx-auto -mt-1"></div>
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-gray-900">Filter Penjualan</h3>
                    <button type="button" @click="filterSheetOpen = false" class="min-w-[44px] min-h-[44px] -mr-2 inline-flex items-center justify-center text-gray-500">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form method="GET" action="{{ route('admin.penjualan.index') }}" class="space-y-4">
                    @if ($searchNomor) <input type="hidden" name="nomor" value="{{ $searchNomor }}"> @endif
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5">Tanggal Mulai</label>
                            <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="w-full min-h-[44px] rounded-xl border border-gray-200 px-3 text-xs text-gray-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5">Tanggal Selesai</label>
                            <input type="date" name="tanggal_selesai" value="{{ $tanggalSelesai }}" class="w-full min-h-[44px] rounded-xl border border-gray-200 px-3 text-xs text-gray-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Petugas Kasir</label>
                        <select name="kasir_id" class="w-full min-h-[44px] rounded-xl border border-gray-200 px-3.5 text-sm text-gray-900 focus:border-[#166534] focus:ring-1 focus:ring-[#166534]">
                            <option value="">Semua Kasir</option>
                            @foreach ($kasirOptions as $k)
                                <option value="{{ $k->id }}" {{ (string) $kasirId === (string) $k->id ? 'selected' : '' }}>{{ $k->name }} ({{ $k->role }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Status Transaksi</label>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['' => 'Semua', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $val => $lbl)
                                <label class="cursor-pointer">
                                    <input type="radio" name="status" value="{{ $val }}" {{ (string) $status === (string) $val ? 'checked' : '' }} class="peer sr-only">
                                    <span class="min-h-[44px] px-2 rounded-xl border border-gray-200 bg-gray-50 text-xs font-bold text-gray-700 flex items-center justify-center peer-checked:bg-[#166534] peer-checked:text-white peer-checked:border-[#166534] transition">{{ $lbl }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 pt-2">
                        <a href="{{ route('admin.penjualan.index') }}" class="min-h-[44px] rounded-xl border border-gray-200 bg-white text-xs font-bold text-gray-700 inline-flex items-center justify-center">Reset</a>
                        <button type="submit" class="min-h-[44px] rounded-xl bg-[#166534] text-white text-xs font-bold shadow-sm">Terapkan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TABEL DAFTAR PENJUALAN -->
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-gray-900">Daftar Transaksi Penjualan</h2>
                    <p class="text-xs text-gray-500">Menampilkan 15 transaksi per halaman</p>
                </div>
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-gray-200 bg-gray-50 text-gray-500 uppercase font-semibold text-[11px] tracking-wider">
                            <th class="py-3 px-4">No. Nota</th>
                            <th class="py-3 px-4">Waktu Transaksi</th>
                            <th class="py-3 px-4">Kasir</th>
                            <th class="py-3 px-4">Jumlah Barang</th>
                            <th class="py-3 px-4 text-right">Total Belanja</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($penjualanList as $p)
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="py-3.5 px-4 font-mono font-bold text-gray-900">
                                    {{ $p->nomor }}
                                </td>
                                <td class="py-3.5 px-4 text-gray-700">
                                    <div>{{ $p->waktu_transaksi->format('d/m/Y') }}</div>
                                    <div class="text-[10px] text-gray-400 font-mono">{{ $p->waktu_transaksi->format('H:i') }} WIT</div>
                                </td>
                                <td class="py-3.5 px-4 text-gray-700">
                                    <div class="font-semibold text-gray-900">{{ $p->user?->name ?? 'Kasir' }}</div>
                                    <div class="text-[10px] text-gray-400">@<span>{{ $p->user?->username ?? '-' }}</span></div>
                                </td>
                                <td class="py-3.5 px-4 text-gray-700">
                                    {{ $p->detail->sum('jumlah') }} barang
                                    <span class="text-[10px] text-gray-400 block">({{ $p->detail->count() }} jenis barang)</span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-bold tabular-nums text-gray-900">
                                    Rp {{ number_format($p->total, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if ($p->status === 'selesai')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#DCFCE7] text-[#166534]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#166534]"></span>
                                            <span>Selesai</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span>Dibatalkan</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="{{ route('admin.penjualan.show', $p->id) }}" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-gray-50 border border-gray-200 text-xs font-semibold text-gray-700 transition">
                                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-gray-400">
                                    <svg class="w-10 h-10 mx-auto text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"/>
                                        <line x1="8" y1="21" x2="16" y2="21"/>
                                        <line x1="12" y1="17" x2="12" y2="21"/>
                                    </svg>
                                    <p class="font-medium text-xs text-gray-600">Belum ada transaksi penjualan yang cocok dengan filter.</p>
                                    <a href="{{ route('kasir.index') }}" class="text-[#166534] font-semibold text-xs mt-2 inline-block hover:underline">
                                        Mulai Penjualan Baru di Layar Kasir &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- TAMPILAN MOBILE: KARTU BERTUMPUK & RAMAH JEMPOL -->
            <div class="md:hidden divide-y divide-gray-100">
                @forelse ($penjualanList as $p)
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-xs font-bold text-gray-900 truncate">{{ $p->nomor }}</p>
                                <p class="text-[11px] text-gray-500 mt-0.5">{{ $p->waktu_transaksi->format('d/m/Y, H:i') }} WIT</p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if (($p->metode_bayar ?? 'tunai') === 'qris')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">QRIS</span>
                                @endif
                                @if ($p->status === 'selesai')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#DCFCE7] text-[#166534]">Selesai</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Dibatalkan</span>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2 bg-gray-50 border border-gray-100 rounded-xl p-2.5 text-xs">
                            <div class="col-span-2">
                                <span class="text-[10px] text-gray-400 block">Total Belanja</span>
                                <span class="text-base font-black text-gray-900 tabular-nums">Rp {{ number_format($p->total, 0, ',', '.') }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-gray-400 block">Jumlah</span>
                                <span class="font-bold text-gray-800">{{ $p->detail->sum('jumlah') }} barang</span>
                            </div>
                            <div class="col-span-3 pt-1.5 border-t border-gray-200/70 flex items-center justify-between text-[11px] text-gray-500">
                                <span>Kasir</span>
                                <span class="font-semibold text-gray-800">{{ $p->user?->name ?? 'Kasir' }}</span>
                            </div>
                        </div>

                        <a href="{{ route('admin.penjualan.show', $p->id) }}"
                           class="min-h-[44px] w-full rounded-xl bg-white hover:bg-gray-50 border border-gray-200 text-xs font-bold text-gray-800 inline-flex items-center justify-center gap-1.5">
                            <span>Lihat Detail Nota</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                @empty
                    <div class="py-12 px-4 text-center text-gray-400">
                        <p class="font-medium text-xs text-gray-600">Belum ada transaksi penjualan yang cocok dengan filter.</p>
                        <a href="{{ route('kasir.index') }}" class="text-[#166534] font-semibold text-xs mt-2 inline-block hover:underline">Mulai Penjualan Baru di Layar Kasir &rarr;</a>
                    </div>
                @endforelse
            </div>

            <!-- Paginasi -->
            @if ($penjualanList->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $penjualanList->links() }}
                </div>
            @endif
        </div>

    </div>
</x-layouts.admin>
