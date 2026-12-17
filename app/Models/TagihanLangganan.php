<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKios;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagihanLangganan extends Model
{
    use HasFactory, BelongsToKios;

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
}
