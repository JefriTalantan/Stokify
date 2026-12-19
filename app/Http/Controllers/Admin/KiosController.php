<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Services\QrisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class KiosController extends Controller
{
    /**
     * Tampilkan formulir pengaturan profil kios dan statistik kios.
     */
    public function index(Request $request): View
    {
        $kios = $request->user()->kios;

        // Informasi statistik read-only
        $kasirAktifCount = $kios->users()
            ->where('role', 'kasir')
            ->where('is_aktif', true)
            ->count();

        $barangCount = $kios->barang()->count();

        return view('admin.kios.index', [
            'kios' => $kios,
            'kasirAktifCount' => $kasirAktifCount,
            'barangCount' => $barangCount,
        ]);
    }

    /**
     * Simpan perubahan profil kios.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kios' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
        ], [
            'nama_kios.required' => 'Nama kios wajib diisi.',
            'nama_kios.max' => 'Nama kios maksimal 100 karakter.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'no_telepon.max' => 'Nomor telepon maksimal 20 karakter.',
        ]);

        $kios = $request->user()->kios;

        $dataLama = [
            'nama_kios' => $kios->nama_kios,
            'alamat' => $kios->alamat,
            'no_telepon' => $kios->no_telepon,
        ];

        // Simpan hanya data yang divalidasi ke kios milik admin saat ini
        $kios->update([
            'nama_kios' => $validated['nama_kios'],
            'alamat' => $validated['alamat'] ?? null,
            'no_telepon' => $validated['no_telepon'] ?? null,
        ]);

        $dataBaru = [
            'nama_kios' => $kios->nama_kios,
            'alamat' => $kios->alamat,
            'no_telepon' => $kios->no_telepon,
        ];

        // Catat log aktivitas perubahan profil kios
        LogAktivitas::catat(
            'kios.ubah',
            "Memperbarui profil kios '{$kios->nama_kios}'",
            $dataLama,
            $dataBaru
        );

        return redirect()->route('admin.kios.index')->with('success', 'Profil kios berhasil diperbarui.');
    }

    /**
     * Simpan atau perbarui pengaturan QRIS milik kios (khusus Admin Kios).
     */
    public function updateQris(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'qris_payload' => ['nullable', 'string', 'max:2000'],
            'qris_merchant_name' => ['nullable', 'string', 'max:150'],
        ], [
            'qris_image.image' => 'File QRIS harus berupa gambar (JPG, PNG, atau WEBP).',
            'qris_image.mimes' => 'Format gambar QRIS harus JPG, PNG, atau WEBP.',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 4 MB.',
            'qris_payload.max' => 'Kode string QRIS terlalu panjang (maksimal 2000 karakter).',
            'qris_merchant_name.max' => 'Nama merchant QRIS maksimal 150 karakter.',
        ]);

        $kios = $request->user()->kios;
        $qrisPayload = filled($validated['qris_payload'] ?? null) ? trim($validated['qris_payload']) : null;

        if ($qrisPayload && ! QrisService::parseTlv($qrisPayload)) {
            return back()->withInput()->withErrors([
                'qris_payload' => 'Kode string QRIS tidak sesuai standar QRIS Nasional (EMVCo). Pastikan Anda mengunggah gambar QRIS resmi.',
            ]);
        }

        if (! $request->hasFile('qris_image') && ! $qrisPayload && ! $kios->qris_image_path) {
            return back()->withInput()->withErrors([
                'qris_image' => 'Silakan unggah gambar QRIS terlebih dahulu.',
            ]);
        }

        $dataLama = [
            'has_qris_dinamis' => $kios->hasQrisDinamis(),
            'qris_merchant_name' => $kios->qris_merchant_name,
            'has_qris_image' => filled($kios->qris_image_path),
        ];

        $imagePath = $kios->qris_image_path;
        if ($request->hasFile('qris_image')) {
            if ($imagePath && Storage::disk('local')->exists($imagePath)) {
                Storage::disk('local')->delete($imagePath);
            }
            $imagePath = $request->file('qris_image')->store('qris-kios/' . $kios->id, 'local');
        }

        $merchantName = trim((string) ($validated['qris_merchant_name'] ?? ''));
        if ($merchantName === '' && $qrisPayload) {
            $merchantName = QrisService::extractMerchantName($qrisPayload) ?? '';
        }
        if ($merchantName === '') {
            $merchantName = $kios->nama_kios;
        }

        $kios->update([
            'qris_payload' => $qrisPayload,
            'qris_merchant_name' => $merchantName,
            'qris_image_path' => $imagePath,
        ]);

        $dataBaru = [
            'has_qris_dinamis' => $kios->hasQrisDinamis(),
            'qris_merchant_name' => $kios->qris_merchant_name,
            'has_qris_image' => filled($kios->qris_image_path),
        ];

        LogAktivitas::catat(
            'kios.qris_ubah',
            "Memperbarui pengaturan QRIS kios '{$kios->nama_kios}'",
            $dataLama,
            $dataBaru
        );

        $pesan = $qrisPayload
            ? 'QRIS kios berhasil disimpan! Nominal belanja akan terkunci otomatis saat pembeli scan di Mesin Kasir POS.'
            : 'Gambar QRIS kios berhasil disimpan (mode gambar cadangan). Pastikan kasir memeriksa nominal transfer pembeli sebelum konfirmasi.';

        return redirect()->route('admin.kios.index')->with('success', $pesan);
    }

    /**
     * Hapus pengaturan QRIS milik kios beserta file gambar privatnya (khusus Admin Kios).
     */
    public function destroyQris(Request $request): RedirectResponse
    {
        $kios = $request->user()->kios;

        if (! $kios->hasQris()) {
            return redirect()->route('admin.kios.index')->with('warning', 'Kios Anda belum memiliki pengaturan QRIS untuk dihapus.');
        }

        $dataLama = [
            'has_qris_dinamis' => $kios->hasQrisDinamis(),
            'qris_merchant_name' => $kios->qris_merchant_name,
            'has_qris_image' => filled($kios->qris_image_path),
        ];

        if ($kios->qris_image_path && Storage::disk('local')->exists($kios->qris_image_path)) {
            Storage::disk('local')->delete($kios->qris_image_path);
        }

        $kios->update([
            'qris_payload' => null,
            'qris_merchant_name' => null,
            'qris_image_path' => null,
        ]);

        LogAktivitas::catat(
            'kios.qris_hapus',
            "Menghapus pengaturan QRIS kios '{$kios->nama_kios}'",
            $dataLama,
            [
                'has_qris_dinamis' => false,
                'qris_merchant_name' => null,
                'has_qris_image' => false,
            ]
        );

        return redirect()->route('admin.kios.index')->with('success', 'Pengaturan QRIS kios berhasil dihapus.');
    }
}
