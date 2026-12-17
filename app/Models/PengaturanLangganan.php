<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanLangganan extends Model
{
    protected $table = 'pengaturan_langganan';

    protected $fillable = [
        'hari_trial',
        'harga_1_bulan',
        'harga_6_bulan',
        'harga_1_tahun',
        'qris_payload',
        'qris_image_path',
        'qris_merchant_name',
        'nama_bank',
        'nomor_rekening',
        'atas_nama_rekening',
        'email_admin',
    ];

    protected $casts = [
        'hari_trial' => 'integer',
        'harga_1_bulan' => 'integer',
        'harga_6_bulan' => 'integer',
        'harga_1_tahun' => 'integer',
    ];

    /**
     * Nilai bawaan jika tabel belum ada atau belum memiliki baris.
     */
    public static function defaults(): array
    {
        return [
            'hari_trial' => 7,
            'harga_1_bulan' => 35000,
            'harga_6_bulan' => 159000,
            'harga_1_tahun' => 299000,
            'qris_payload' => null,
            'qris_image_path' => null,
            'qris_merchant_name' => 'Stokify Official',
            'nama_bank' => null,
            'nomor_rekening' => null,
            'atas_nama_rekening' => null,
            'email_admin' => 'stokify.app27@gmail.com',
        ];
    }

    /**
     * Ambil baris pengaturan aktif dengan aman (tahan jika database belum dimigrasi).
     */
    public static function ambil(): self
    {
        try {
            $row = static::query()->first();
            if ($row) {
                return $row;
            }
        } catch (\Throwable $e) {
            return new static(static::defaults());
        }

        return new static(static::defaults());
    }

    /**
     * Ambil atau buat baris pengaturan di database (untuk penyimpanan Super Admin).
     */
    public static function ambilAtauBuat(): self
    {
        $row = static::query()->first();
        if (! $row) {
            $row = static::query()->create(static::defaults());
        }

        return $row;
    }

    /**
     * Daftar paket langganan terstruktur sesuai harga aktif saat ini.
     */
    public function daftarPaket(): array
    {
        return [
            '1_bulan' => [
                'kode' => '1_bulan',
                'nama' => 'Paket 1 Bulan',
                'durasi_hari' => 30,
                'label_durasi' => '30 Hari',
                'harga' => (int) $this->harga_1_bulan,
                'hemat' => null,
                'populer' => false,
                'deskripsi' => 'Fleksibel untuk operasional bulanan kios Anda.',
            ],
            '6_bulan' => [
                'kode' => '6_bulan',
                'nama' => 'Paket 6 Bulan',
                'durasi_hari' => 180,
                'label_durasi' => '180 Hari',
                'harga' => (int) $this->harga_6_bulan,
                'hemat' => max(0, ((int) $this->harga_1_bulan * 6) - (int) $this->harga_6_bulan),
                'populer' => true,
                'deskripsi' => 'Pilihan paling diminati untuk kios yang sudah berjalan stabil.',
            ],
            '1_tahun' => [
                'kode' => '1_tahun',
                'nama' => 'Paket 1 Tahun',
                'durasi_hari' => 365,
                'label_durasi' => '365 Hari',
                'harga' => (int) $this->harga_1_tahun,
                'hemat' => max(0, ((int) $this->harga_1_bulan * 12) - (int) $this->harga_1_tahun),
                'populer' => false,
                'deskripsi' => 'Harga paling hemat untuk ketenangan operasional setahun penuh.',
            ],
        ];
    }
}
