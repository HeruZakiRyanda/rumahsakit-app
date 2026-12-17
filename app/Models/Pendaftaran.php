<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Pendaftaran extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DILAYANI = 'dilayani';

    public const STATUS_SELESAI = 'selesai';

    public const DISPLAY_NEXT_LIMIT = 5;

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

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu verifikasi',
            self::STATUS_DISETUJUI => 'Menunggu pemeriksaan',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_DILAYANI => 'Sedang diperiksa',
            self::STATUS_SELESAI => 'Selesai',
            default => $this->status,
        };
    }

    public function scopeInCallQueue(Builder $query, string $date): Builder
    {
        return $query->whereDate('tanggal_kunjungan', $date)
            ->whereIn('status', [
                self::STATUS_DISETUJUI,
                self::STATUS_DILAYANI,
            ]);
    }

    /**
     * Ringkas antrean satu dokter menjadi nomor yang sedang dipanggil dan nomor berikutnya.
     *
     * @param  Collection<int, self>  $appointments
     * @return array{
     *     current: self|null,
     *     current_number: int|null,
     *     current_numbers: list<int>,
     *     next_numbers: list<int>,
     *     has_current: bool,
     *     has_waiting: bool
     * }
     */
    public static function summarizeDoctorQueue(
        Collection $appointments,
        int $nextLimit = self::DISPLAY_NEXT_LIMIT,
    ): array {
        $currentAppointments = $appointments
            ->where('status', self::STATUS_DILAYANI)
            ->values();
        $current = $currentAppointments->first();
        $waiting = $appointments
            ->where('status', self::STATUS_DISETUJUI)
            ->values();

        return [
            'current' => $current,
            'current_number' => $current?->nomor_antrean !== null ? (int) $current->nomor_antrean : null,
            'current_numbers' => $currentAppointments
                ->pluck('nomor_antrean')
                ->filter(fn ($number): bool => $number !== null)
                ->map(fn ($number): int => (int) $number)
                ->values()
                ->all(),
            'next_numbers' => $waiting
                ->take($nextLimit)
                ->pluck('nomor_antrean')
                ->filter(fn ($number): bool => $number !== null)
                ->map(fn ($number): int => (int) $number)
                ->values()
                ->all(),
            'has_current' => $currentAppointments->isNotEmpty(),
            'has_waiting' => $waiting->isNotEmpty(),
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

    public function pemeriksaan(): HasOne
    {
        return $this->hasOne(Pemeriksaan::class);
    }
}
