<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resep extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DIRACIK = 'diracik';

    public const STATUS_SIAP_DIAMBIL = 'siap_diambil';

    public const STATUS_SELESAI = 'selesai';

    /**
     * @var list<string>
     */
    public const STATUS_AKTIF = [
        self::STATUS_MENUNGGU,
        self::STATUS_DIRACIK,
        self::STATUS_SIAP_DIAMBIL,
    ];

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => 'Menunggu',
            self::STATUS_DIRACIK => 'Diracik',
            self::STATUS_SIAP_DIAMBIL => 'Siap diambil',
            self::STATUS_SELESAI => 'Selesai',
            default => $this->status,
        };
    }

    public function nextStatus(): ?string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => self::STATUS_DIRACIK,
            self::STATUS_DIRACIK => self::STATUS_SIAP_DIAMBIL,
            self::STATUS_SIAP_DIAMBIL => self::STATUS_SELESAI,
            default => null,
        };
    }

    public function nextStatusLabel(): ?string
    {
        return match ($this->nextStatus()) {
            self::STATUS_DIRACIK => 'Mulai racik',
            self::STATUS_SIAP_DIAMBIL => 'Tandai siap diambil',
            self::STATUS_SELESAI => 'Selesaikan penyerahan',
            default => null,
        };
    }

    protected $fillable = [
        'pendaftaran_id',
        'dokter_id',
        'diserahkan_oleh',
        'status',
        'diserahkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'diserahkan_pada' => 'datetime',
        ];
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    public function dokter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dokter_id');
    }

    public function petugasFarmasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diserahkan_oleh');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemResep::class);
    }
}
