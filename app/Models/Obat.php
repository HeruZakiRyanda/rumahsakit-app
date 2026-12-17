<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Obat extends Model
{
    protected $fillable = [
        'nama',
        'satuan',
        'stok',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function itemReseps(): HasMany
    {
        return $this->hasMany(ItemResep::class);
    }
}
