# Laporan Rekaman & Naskah Voice Over — Review Stokify (IG Story 1080×1920)

- **Aplikasi**: Stokify (`https://stokifyapp.com`)
- **Akun Demo**: Admin `demo@gmail.com` (Kios Demo)
- **Format Video**: Vertikal **1080×1920 (9:16)**, H.264 (`yuv420p`, 30 fps) — skala responsif `432×768` × `2.5` untuk Instagram Story
- **Suara Voice Over**: `edge-tts` — `id-ID-ArdiNeural` (Pria, hangat, kecepatan `-8%`)
- **Total Durasi**: Klip video tanpa audio `257,80 detik` (~4 menit 18 detik) · Audio VO `237,18 detik` (~3 menit 57 detik) · Video gabungan siap unggah `241,10 detik` (~4 menit 1 detik)

## Struktur Folder Hasil

- `clips/` — 11 klip layar murni tanpa audio (`01-landing.mp4` s/d `10-penutup.mp4`, termasuk bonus `08b-struk.mp4`)
- `audio/` — 11 file voice over per adegan (`.mp3`) + file teks naskahnya (`.txt`)
- `combined/` — 11 klip **siap unggah IG Story** yang sudah digabung video + voice over (`*-vo.mp4`)
- `screenshots/` — tangkapan layar bukti kondisi nyata & temuan UI

---

## 1. Tabel Adegan, Durasi, dan Naskah Voice Over Final

| No | Nama Klip | Durasi Klip | Durasi Audio | Gabungan (`-vo.mp4`) | Naskah Voice Over Final |
|---:|---|---:|---:|---:|---|
| 1 | `01-landing` | 41,83 dtk | 38,93 dtk | 39,23 dtk | Pernah nggak sih ribet ngatur stok barang di toko kalau masih dicatat di buku. Kadang kita lupa sisa stok tinggal berapa, pas pembeli nyari barangnya sudah habis. Nah, kali ini aku mau bahas aplikasi kasir dan stok bernama Stokify. Bisa langsung dibuka lewat browser di stokify app titik com. Cocok buat warung, toko kelontong, minimarket, sampai usaha yang punya banyak kasir. Ada ruang data terpisah untuk tiap usaha, jadi nggak bakal tercampur. Di bagian harga juga ada uji coba gratis tujuh hari di awal. Oke, langsung kita masuk dan lihat isinya. |
| 2 | `02-login` | 29,37 dtk | 27,00 dtk | 27,30 dtk | Kita masuk dulu pakai akun admin demo. Begitu login, kita langsung lihat Dashboard yang rapi dan enak dibaca di HP. Di sini ada omzet hari ini, jumlah transaksi, dan laba kotor. Di bawahnya ada grafik penjualan tujuh hari terakhir. Nah, di pojok kanan atas ada ikon lonceng notifikasi. Kalau stok barang mulai menipis, peringatannya langsung muncul di sana. |
| 3 | `03-qris` | 15,37 dtk | 13,61 dtk | 13,91 dtk | Ini menu Pengaturan Kios, bagian pembayaran kris. Di akun demo ini krisnya memang belum diatur. Tapi jelas tertulis, cuma admin yang boleh mengubahnya, dan tiap perubahan tercatat. |
| 4 | `04-tambah-barang` | 28,43 dtk | 27,65 dtk | 27,95 dtk | Sekarang kita tambah barang baru di menu Data Barang. Ada tombol scan kamera buat baca barcode, cuma perangkat ini tidak ada kamera. Jadi kita pilih kategori minuman, kodenya langsung terisi otomatis. Kita isi nama Air Mineral enam ratus mililiter, harga modal, dan harga jual. Stok awalnya dua puluh botol, batas minimum lima. Simpan, langsung muncul di daftar. |
| 5 | `05-atur-stok` | 25,63 dtk | 25,68 dtk | 26,30 dtk | Kalau mau tambah atau koreksi stok, kita bisa pakai menu Penyesuaian Stok. Kita pilih barang yang tadi, lalu ubah jenisnya ke koreksi lainnya. Arahnya kita pilih tambah, masukkan jumlah lima botol, lalu tulis alasannya. Begitu disimpan, stok langsung tercatat rapi dengan nomor dokumen sendiri. Dokumennya permanen, jadi nggak bisa sembarangan diubah atau dihapus. |
| 6 | `06-ganti-kasir` | 15,87 dtk | 13,06 dtk | 13,36 dtk | Seharusnya di sini kita pindah ke akun kasir. Tapi di kios demo ini, akun kasirnya memang belum ada. Untungnya akun admin juga bisa langsung membuka layar Kasir pos lewat menu samping. |
| 7 | `07-kasir-pos` | 15,00 dtk | 15,53 dtk | 16,13 dtk | Nah, ini tampilan layar Kasir pos di HP, rapi dan ramah jempol. Tinggal ketik nama barang di kolom pencarian, lalu ketuk kartunya. Barangnya langsung masuk ke keranjang belanja, dan totalnya otomatis dihitung. |
| 8 | `08-bayar-tunai` | 17,07 dtk | 15,91 dtk | 16,21 dtk | Untuk bayar tunai, kita tinggal ketuk tombol nominal cepat seperti sepuluh ribu. Kembaliannya langsung terhitung otomatis sebesar enam ribu lima ratus. Tinggal selesaikan transaksi, lalu muncul ringkasan selesai dengan tombol cetak struk. |
| 8b | `08b-struk` *(bonus)* | 14,63 dtk | 12,96 dtk | 13,26 dtk | Ini tampilan struknya, sudah rapi buat printer thermal. Kita bisa pilih ukuran kertas lima puluh delapan milimeter, atau delapan puluh milimeter. Tinggal cetak buat dikasih ke pembeli. |
| 9 | `09-bayar-qris` | 12,80 dtk | 10,99 dtk | 11,29 dtk | Kalau kita pindah ke pilihan kris, sistemnya langsung jujur mengingatkan. Karena kris kios demo belum diatur, tombol konfirmasi pembayaran ikut terkunci otomatis. |
| 10 | `10-penutup` | 41,80 dtk | 35,86 dtk | 36,16 dtk | Sekarang kita balik lagi ke Dashboard. Tuh kelihatan, omzet hari ini langsung naik jadi tiga ribu lima ratus, dengan satu transaksi dan laba seribu rupiah. Di daftar barang, stok Air Mineral juga otomatis berkurang jadi dua puluh empat botol. Selain itu ada halaman analisis performa dan rekomendasi restok, tampilannya rapi di HP. Nah, kalau mau coba sendiri, buka aja stokify app titik com. Ada uji coba gratis tujuh hari, lalu pilihannya mulai dari paket satu bulan, enam bulan, sampai satu tahun. |

> **Catatan teknis audio**: Untuk `05-atur-stok` (+0,05 dtk) dan `07-kasir-pos` (+0,53 dtk), frame terakhir video gabungan ditahan otomatis (`tpad`) agar kalimat terakhir tidak terpotong.

---

## 2. Perbedaan Antara Naskah Awal dan Kenyataan di Web

1. **QRIS Kios Demo belum diatur (`Belum Diatur`)**: Naskah awal menyebut pratinjau QRIS dengan badge *"Nominal Otomatis: Aktif"*, fitur *"Perbesar QRIS"*, dan tombol *"Konfirmasi Pembayaran QRIS Selesai"*. Di akun Kios Demo saat diuji, QRIS belum diunggah sehingga:
   - Di **Pengaturan Kios → Pembayaran QRIS Mesin Kasir (POS)** tampil status `Belum Diatur` / `Belum ada QRIS`.
   - Di **Kasir POS → tab QRIS** tampil peringatan `QRIS Kios Belum Diatur` dengan tombol `Konfirmasi Pembayaran QRIS Selesai` **nonaktif (disabled)**.
   - Sesuai aturan keamanan, QRIS tidak diubah/diunggah.
2. **Belum ada akun kasir terpisah (0 Petugas)**: Naskah awal meminta keluar dari admin dan login ke akun kasir. Di halaman **Kelola Kasir** Kios Demo tampil `Belum Ada Akun Kasir` (`KASIR AKTIF: 0 Petugas`). Sesuai konfirmasi, pengujian **Kasir POS** dilakukan langsung menggunakan akun Admin `DEMO`.
3. **Shift #27 sudah aktif**: Saat membuka `Kasir POS`, sudah ada **Shift #27** yang sedang berjalan sejak `22 Dec 2026, 20:38` (modal awal Rp 100.000, penjualan sebelumnya Rp 12.000), sehingga layar buka shift awal tidak dimunculkan dan shift lama tidak ditutup agar data demo tidak rusak.
4. **Scan Barcode Kamera tanpa kamera fisik**: Naskah awal menggambarkan suara *beep* dan barcode masuk otomatis. Karena perangkat perekam tidak memiliki kamera, tombol `Scan Kamera` diuji sekali dan menampilkan dialog peringatan izin kamera. Penambahan barang dilanjutkan dengan kode otomatis (`MNM-0001`).
5. **Nama menu**: Di sidebar bernama **`Pengaturan Kios`** (di dalamnya ada tab `Profil Kios`, `Kelola Kasir`, dan `Log Aktivitas`), bukan menu terpisah `Profil Kios`.
6. **Data barang awal sudah berisi `Le Minerale 600ml`**: Agar tidak tampak duplikat, barang demo yang ditambahkan dinamai **`Air Mineral 600 ml`** (`MNM-0001`).
7. **Analisis Pareto masih 0**: Karena data transaksi Kios Demo masih sangat sedikit, pada halaman **Analisis Performa (Pareto)** angka `Fast Moving`, `Normal`, `Slow Moving`, dan `Tidak Laku` masih bernilai `0` (namun `Modal Tertahan: Rp 101.400` dan `Total Frekuensi Terbanyak: 1 nota` tampil).
8. **Tombol `Cetak Struk` membuka tab baru (`target="_blank"`)**: Setelah transaksi tunai selesai, halaman tetap berada di `/kasir` dengan modal sukses (`TRX-20261223-0001`), dan tombol `Cetak Struk` membuka `/kasir/penjualan/22/struk` di tab baru. Oleh karena itu ditambahkan klip terpisah `08b-struk.mp4` yang dibuka dari `Riwayat`.
9. **Halaman harga saat sudah login**: Saat masih login, mengakses `https://stokifyapp.com/` akan diarahkan ke `/admin/dashboard`. Pada klip `10-penutup`, bagian harga ditampilkan lewat halaman `/langganan` (Paket 1 Bulan Rp 49.000, Paket 6 Bulan Rp 249.000, Paket 1 Tahun Rp 399.000).

---

## 3. Data Demo yang Dibuat Selama Pengujian (Transparan)

- **Barang baru**: `Air Mineral 600 ml` (`MNM-0001`), Kategori `Minuman (MNM)`, Modal `Rp 2.500`, Jual `Rp 3.500`, Stok awal `20 botol`, Minimum `5 botol`.
- **Penyesuaian stok**: `PS-20261223-0001` (`Koreksi Lainnya`, `Tambah +5 botol`, stok jadi `25 botol`).
- **Transaksi tunai**: `TRX-20261223-0001` (`1 botol × Rp 3.500 = Rp 3.500`, bayar `Rp 10.000`, kembali `Rp 6.500`, stok otomatis turun menjadi `24 botol`).
- **Dashboard sebelum → sesudah**:
  - Penjualan Hari Ini: `Rp 0` → `Rp 3.500`
  - Transaksi Hari Ini: `0` → `1`
  - Laba Kotor Hari Ini: `Rp 0` → `Rp 1.000`
  - Nilai Aset Persediaan: `Rp 374.900 (5 jenis)` → `Rp 434.900 (6 jenis)`

---

## 4. Daftar Bug, Kekurangan UI, dan Temuan UX

Tidak ditemukan error JavaScript (`pageerror`) maupun `console.error` di seluruh 11 klip yang direkam. Namun ada beberapa temuan UI/UX minor yang layak dirapikan:

1. **Judul `<title>` halaman Login tidak konsisten**
   - **Langkah ulang**: Buka `https://stokifyapp.com/` lalu buka `https://stokifyapp.com/login`.
   - **Hasil**: Landing page berjudul `Stokify - Sistem Kasir & Manajemen Stok Usaha`, sedangkan halaman login berjudul `Stokifyapp - Sistem Kasir & Manajemen Stok Usaha`.
2. **Breadcrumb duplikat / kurang akurat di beberapa halaman Admin**
   - **Langkah ulang**: Login sebagai admin lalu buka:
     - `/admin/dashboard` → breadcrumb topbar tertulis **`Dashboard / Dashboard`**.
     - `/admin/kios` dan `/admin/laporan` → breadcrumb topbar tertulis **`Dashboard / Dashboard Admin`** (bukan nama halaman sebenarnya).
     - `/admin/analisis` dan `/admin/analisis/rekomendasi` → breadcrumb topbar menyertakan akhiran `- Stokify` (`Dashboard / Analisis Performa Barang - Stokify`).
     - `/admin/barang`, `/admin/barang/create`, dan `/admin/penyesuaian-stok/create` → tampil **dua breadcrumb bertumpuk** (satu di topbar putih, satu lagi di badan halaman).
3. **Duplikasi kata `"kios Kios Demo"` pada subjudul Dashboard**
   - **Langkah ulang**: Buka `/admin/dashboard` dengan kios bernama `Kios Demo`.
   - **Hasil**: Subjudul tertulis *"Ringkasan performa penjualan, ketersediaan stok, dan kasir **kios Kios Demo**."*
4. **Error kamera memakai native `alert()` browser**
   - **Langkah ulang**: Buka `/admin/barang/create` pada perangkat tanpa kamera / izin kamera ditolak, lalu klik **`Scan Kamera`**.
   - **Hasil**: Muncul popup native browser `alert('Tidak dapat mengakses kamera: ...')` yang memblokir tab (bukan pesan inline/modal di dalam UI aplikasi).
5. **Teks input unggah QRIS masih berbahasa Inggris**
   - **Langkah ulang**: Buka `/admin/kios`, gulir ke `Pembayaran QRIS Mesin Kasir (POS)`.
   - **Hasil**: Tombol input file bawaan browser menampilkan `"Choose File / No file chosen"` di tengah antarmuka berbahasa Indonesia.
6. **Rekomendasi untuk Demo Publik**
   - Disarankan menyediakan **1 akun kasir demo** serta mengunggah **1 gambar QRIS demo contoh** (yang ditandai khusus demo) agar calon pengguna bisa langsung mencoba alur perpindahan peran dan fitur nominal QRIS terkunci.
