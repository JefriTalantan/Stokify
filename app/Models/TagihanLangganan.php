<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKios;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagihanLangganan extends Model
{
    use HasFactory, BelongsToKios;

    /**
     * Batas waktu pembayaran tagihan dalam jam sebelum otomatis kedaluwarsa.
     */
    public const BATAS_BAYAR_JAM = 24;

    protected $table = 'tagihan_langganan';

    protected $fillable = [
        'kios_id',
        'user_id',
        'nomor_tagihan',
        'paket',
        'nama_paket',
        'durasi_hari',
        'harga_dasar',
        'kode_unik',
        'total_bayar',
        'qris_dinamis',
        'bukti_bayar',
        'bukti_hash',
        'status',
        'catatan_admin',
        'diunggah_pada',
        'diverifikasi_pada',
        'diverifikasi_oleh',
    ];

    protected $casts = [
        'durasi_hari' => 'integer',
        'harga_dasar' => 'integer',
        'kode_unik' => 'integer',
        'total_bayar' => 'integer',
        'diunggah_pada' => 'datetime',
        'diverifikasi_pada' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Tandai seluruh tagihan belum dibayar yang melewati batas waktu 24 jam sebagai kedaluwarsa.
     */
    public static function tandaiKedaluwarsaOtomatis(): int
    {
        return static::withoutGlobalScopes()
            ->where('status', 'menunggu_pembayaran')
            ->where('created_at', '<', now('Asia/Jayapura')->subHours(self::BATAS_BAYAR_JAM))
            ->update(['status' => 'kedaluwarsa']);
    }

    /**
     * Waktu batas akhir pembayaran tagihan (24 jam sejak dibuat).
     */
    public function batasBayarPada(): \Carbon\Carbon
    {
        return $this->created_at->copy()->addHours(self::BATAS_BAYAR_JAM);
    }

    /**
     * Cek apakah tagihan ini sudah melewati batas waktu pembayaran.
     */
    public function isKedaluwarsa(): bool
    {
        return $this->status === 'kedaluwarsa'
            || ($this->status === 'menunggu_pembayaran' && $this->created_at && $this->batasBayarPada()->isPast());
    }
}
