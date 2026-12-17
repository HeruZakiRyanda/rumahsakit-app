<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pendaftaran extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DILAYANI = 'dilayani';

    public const STATUS_SELESAI = 'selesai';

    protected $fillable = [
        'pasien_id',
        'staff_id',
        'tanggal_kunjungan',
        'jam',
        'status',
        'nomor_antrean',
        'status_token',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'alasan_penolakan',
    ];

    protected $hidden = [
        'status_token',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kunjungan' => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function diverifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function resep(): HasOne
    {
        return $this->hasOne(Resep::class);
    }
}
