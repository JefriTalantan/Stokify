<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kios extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang terasosiasi dengan model.
     *
     * @var string
     */
    protected $table = 'kios';

    /**
     * Kolom yang dapat diisi secara massal (mass assignable).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nama_kios',
        'alamat',
        'no_telepon',
        'qris_payload',
        'qris_merchant_name',
        'qris_image_path',
        'status',
        'lead_time_hari',
        'hari_pengaman',
        'cakupan_kulakan_hari',
        'batas_stok_berlebih_hari',
        'margin_tipis_persen',
    ];

    /**
     * Casting tipe data kolom.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'lead_time_hari' => 'integer',
        'hari_pengaman' => 'integer',
        'cakupan_kulakan_hari' => 'integer',
        'batas_stok_berlebih_hari' => 'integer',
        'margin_tipis_persen' => 'integer',
        'langganan_berakhir_pada' => 'datetime',
    ];

    /**
     * Cek apakah kios sudah mengunggah QRIS (payload dinamis maupun gambar statis).
     */
    public function hasQris(): bool
    {
        return filled($this->qris_payload) || filled($this->qris_image_path);
    }

    /**
     * Cek apakah kios memiliki payload QRIS EMVCo untuk nominal terkunci otomatis.
     */
    public function hasQrisDinamis(): bool
    {
        return filled($this->qris_payload);
    }

    /**
     * Relasi ke model User (satu kios memiliki banyak user/petugas).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'kios_id');
    }

    /**
     * Relasi ke model Kategori.
     */
    public function kategori(): HasMany
    {
        return $this->hasMany(Kategori::class, 'kios_id');
    }

    /**
     * Relasi ke model Barang.
     */
    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'kios_id');
    }

    /**
     * Relasi ke model MutasiStok.
     */
    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'kios_id');
    }

    /**
     * Relasi ke model LogAktivitas.
     */
    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'kios_id');
    }

    /**
     * Relasi ke model Supplier.
     */
    public function supplier(): HasMany
    {
        return $this->hasMany(Supplier::class, 'kios_id');
    }

    /**
     * Relasi ke transaksi BarangMasuk.
     */
    public function barangMasuk(): HasMany
    {
        return $this->hasMany(BarangMasuk::class, 'kios_id');
    }

    /**
     * Relasi ke transaksi PenyesuaianStok.
     */
    public function penyesuaianStok(): HasMany
    {
        return $this->hasMany(PenyesuaianStok::class, 'kios_id');
    }

    /**
     * Relasi ke transaksi Penjualan.
     */
    public function penjualan(): HasMany
    {
        return $this->hasMany(Penjualan::class, 'kios_id');
    }

    /**
     * Relasi ke shift kasir.
     */
    public function shiftKasir(): HasMany
    {
        return $this->hasMany(ShiftKasir::class, 'kios_id');
    }

    /**
     * Relasi ke riwayat tagihan langganan kios.
     */
    public function tagihanLangganan(): HasMany
    {
        return $this->hasMany(TagihanLangganan::class, 'kios_id');
    }

    /**
     * Cek apakah kios memiliki akses aktif tanpa batas waktu (Owner / Unlimited).
     */
    public function isLanggananUnlimited(): bool
    {
        $tipe = $this->attributes['tipe_langganan'] ?? 'unlimited';

        return $tipe === 'unlimited' || empty($this->attributes['langganan_berakhir_pada']);
    }

    /**
     * Cek apakah masa uji coba (trial) atau masa langganan kios telah kedaluwarsa.
     */
    public function isLanggananKedaluwarsa(): bool
    {
        if ($this->isLanggananUnlimited()) {
            return false;
        }

        return $this->langganan_berakhir_pada->isPast();
    }

    /**
     * Hitung sisa hari aktif langganan / trial (0 jika sudah habis, null jika unlimited).
     */
    public function sisaHariLangganan(): ?int
    {
        if ($this->isLanggananUnlimited()) {
            return null;
        }

        if ($this->langganan_berakhir_pada->isPast()) {
            return 0;
        }

        $jamSisa = now()->diffInHours($this->langganan_berakhir_pada, false);

        return max(1, (int) ceil($jamSisa / 24));
    }

    /**
     * Label status langganan yang mudah dibaca manusia.
     */
    public function labelStatusLangganan(): string
    {
        if ($this->isLanggananUnlimited()) {
            return 'Aktif Permanen';
        }

        if ($this->isLanggananKedaluwarsa()) {
            return ($this->tipe_langganan === 'trial') ? 'Trial Berakhir' : 'Langganan Habis';
        }

        return ($this->tipe_langganan === 'trial') ? 'Uji Coba Gratis' : 'Langganan Aktif';
    }
}
