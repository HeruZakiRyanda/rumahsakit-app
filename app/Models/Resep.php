<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resep extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISERAHKAN = 'diserahkan';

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
