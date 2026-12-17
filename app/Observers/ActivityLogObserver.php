<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\ItemResep;
use App\Models\Pasien;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Resep;
use Illuminate\Database\Eloquent\Model;

class ActivityLogObserver
{
    /**
     * @var array<class-string<Model>, list<string>>
     */
    private const AUDITED_FIELDS = [
        Pasien::class => ['nama', 'no_identitas', 'tgl_lahir', 'jenis_kelamin', 'no_hp', 'alamat', 'staff_id'],
        Pendaftaran::class => [
            'pasien_id',
            'staff_id',
            'tanggal_kunjungan',
            'jam',
            'status',
            'nomor_antrean',
            'diverifikasi_oleh',
            'diverifikasi_pada',
            'alasan_penolakan',
        ],
        Resep::class => [
            'pendaftaran_id',
            'dokter_id',
            'status',
            'diserahkan_oleh',
            'diserahkan_pada',
        ],
        ItemResep::class => ['resep_id', 'obat_id', 'jumlah', 'aturan_pakai'],
        Pemeriksaan::class => ['pendaftaran_id', 'keluhan', 'diagnosis'],
    ];

    public function created(Model $model): void
    {
        $attributes = $model->getAttributes();
        $statusChange = array_key_exists('status', $attributes)
            ? ['old' => null, 'new' => $attributes['status']]
            : null;

        $this->record($model, 'created', array_keys($attributes), $statusChange);
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        $fields = array_keys($changes);
        $statusChange = in_array('status', $fields, true)
            ? [
                'old' => $model->getPrevious()['status'] ?? null,
                'new' => $changes['status'],
            ]
            : null;

        $this->record($model, 'updated', $fields, $statusChange);
    }

    public function deleted(Model $model): void
    {
        $attributes = $model->getAttributes();
        $statusChange = array_key_exists('status', $attributes)
            ? ['old' => $attributes['status'], 'new' => null]
            : null;

        $this->record($model, 'deleted', array_keys($attributes), $statusChange);
    }

    /**
     * @param  list<string>  $fields
     * @param  array{old: mixed, new: mixed}|null  $statusChange
     */
    private function record(Model $model, string $action, array $fields, ?array $statusChange): void
    {
        $auditedFields = self::AUDITED_FIELDS[$model::class] ?? [];
        $fields = array_values(array_intersect($fields, $auditedFields));

        if ($action === 'updated' && $fields === []) {
            return;
        }

        $changes = ['fields' => $fields];

        if ($statusChange !== null) {
            $changes['status'] = $statusChange;
        }

        $userId = auth()->id();

        ActivityLog::query()->create([
            'user_id' => $userId,
            'actor_type' => $userId === null ? 'guest' : 'user',
            'action' => $action,
            'subject_type' => class_basename($model),
            'subject_id' => $model->getKey(),
            'changes' => $changes,
        ]);
    }
}
