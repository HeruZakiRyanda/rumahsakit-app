<?php

use App\Models\ActivityLog;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pendaftaran;
use App\Models\Resep;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function accessAccountForTest(string $role, ?Staff $staff = null): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => $role,
        'staff_id' => $staff?->id,
    ])->save();

    return $user;
}

function auditVisitForTest(Staff $staff, string $status = Pendaftaran::STATUS_SELESAI): Pendaftaran
{
    $pasien = Pasien::query()->create([
        'nama' => 'Pasien Audit',
        'tgl_lahir' => '1990-01-15',
        'jenis_kelamin' => 'P',
        'no_hp' => fake()->unique()->numerify('08##########'),
        'alamat' => 'Alamat untuk pengujian',
        'staff_id' => $staff->id,
    ]);

    return $pasien->pendaftarans()->create([
        'staff_id' => $staff->id,
        'tanggal_kunjungan' => today()->toDateString(),
        'jam' => $staff->jam,
        'status' => $status,
        'nomor_antrean' => 1,
        'status_token' => Str::random(64),
    ]);
}

test('role routes return an Indonesian 403 page for other roles and menus stay role-specific', function () {
    $staff = Staff::factory()->create();
    $accounts = [
        'petugas' => accessAccountForTest('petugas'),
        'dokter' => accessAccountForTest('dokter', $staff),
        'farmasi' => accessAccountForTest('farmasi'),
    ];
    $routes = [
        'petugas' => ['petugas.pendaftaran.index', 'petugas.antrean.pasien'],
        'dokter' => ['dokter.pemeriksaan.index', 'dokter.antrean.index'],
        'farmasi' => ['farmasi.antrean.index'],
    ];
    $navigationLabels = [
        'petugas' => ['Verifikasi Pendaftaran', 'Antrean Pemeriksaan'],
        'dokter' => ['Resep Pemeriksaan', 'Antrean Pasien'],
        'farmasi' => ['Antrean Obat & Stok'],
    ];

    foreach ($accounts as $role => $account) {
        foreach ($routes as $requiredRole => $routeNames) {
            foreach ($routeNames as $routeName) {
                $response = $this->actingAs($account)->get(route($routeName));

                if ($role === $requiredRole) {
                    $response->assertOk();
                } else {
                    $response->assertForbidden()
                        ->assertSee('Akses Ditolak')
                        ->assertSee('Anda tidak memiliki izin untuk mengakses halaman ini.');
                }
            }
        }

        $navigation = $this->actingAs($account)->get('/');
        preg_match(
            '/<nav class="nav nav-pills flex-column gap-2" aria-label="Navigasi utama">(.*?)<\/nav>/s',
            $navigation->getContent(),
            $menuMatches,
        );
        expect($menuMatches)->not->toBeEmpty();
        $menu = $menuMatches[1];

        foreach ($navigationLabels[$role] as $label) {
            expect($menu)->toContain($label);
        }

        expect($menu)->not->toContain('Dashboard')
            ->not->toContain('Jadwal Dokter')
            ->not->toContain('Pendaftaran Pasien');

        foreach ($navigationLabels as $otherRole => $labels) {
            if ($otherRole === $role) {
                continue;
            }

            foreach ($labels as $label) {
                expect($menu)->not->toContain($label);
            }
        }
    }

    $this->actingAs($accounts['petugas'])
        ->get(route('pendaftaran.create'))
        ->assertOk();
});

test('public patient registration writes an audit log without recording personal values', function () {
    $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $staff = Staff::factory()->create(['hari' => $dayNames[today()->isoWeekday()]]);
    $patientName = 'Nama Rahasia Audit';

    $this->post(route('pendaftaran.store'), [
        'nama' => $patientName,
        'no_identitas' => '1234567890123456',
        'tgl_lahir' => '1990-01-15',
        'jenis_kelamin' => 'P',
        'no_hp' => '081234567890',
        'alamat' => 'Alamat Rahasia Audit',
        'staff_id' => $staff->id,
        'tanggal_kunjungan' => today()->toDateString(),
    ])->assertSessionHas('success');

    $patient = Pasien::query()->firstOrFail();
    $patientLog = ActivityLog::query()
        ->where('subject_type', 'Pasien')
        ->where('subject_id', $patient->id)
        ->where('action', 'created')
        ->firstOrFail();

    expect($patientLog->user_id)->toBeNull()
        ->and($patientLog->actor_type)->toBe('guest')
        ->and($patientLog->changes['fields'])->toContain('nama', 'no_hp', 'alamat')
        ->and(json_encode($patientLog->changes))->not->toContain($patientName)
        ->and(json_encode($patientLog->changes))->not->toContain('081234567890')
        ->and(json_encode($patientLog->changes))->not->toContain('Alamat Rahasia Audit');

    $registration = Pendaftaran::query()->firstOrFail();
    $registrationLog = ActivityLog::query()
        ->where('subject_type', 'Pendaftaran')
        ->where('subject_id', $registration->id)
        ->where('action', 'created')
        ->firstOrFail();

    expect($registrationLog->changes['status'])->toBe([
        'old' => null,
        'new' => Pendaftaran::STATUS_MENUNGGU_VERIFIKASI,
    ])->and(json_encode($registrationLog->changes))->not->toContain($registration->status_token);
});

test('prescription audit records status transitions but not medicine names or dosage', function () {
    $staff = Staff::factory()->create();
    $doctor = accessAccountForTest('dokter', $staff);
    $pharmacist = accessAccountForTest('farmasi');
    $visit = auditVisitForTest($staff);
    $medicine = Obat::query()->create([
        'nama' => 'Nama Obat Rahasia',
        'satuan' => 'tablet',
        'stok' => 10,
        'aktif' => true,
    ]);
    $dosage = 'Aturan Pakai Rahasia';

    $this->actingAs($doctor)
        ->post(route('dokter.resep.store', $visit), [
            'items' => [[
                'obat_id' => $medicine->id,
                'jumlah' => 2,
                'aturan_pakai' => $dosage,
            ]],
        ])
        ->assertRedirect(route('dokter.pemeriksaan.index'));

    $prescription = Resep::query()->where('pendaftaran_id', $visit->id)->firstOrFail();
    $createdLog = ActivityLog::query()
        ->where('subject_type', 'Resep')
        ->where('subject_id', $prescription->id)
        ->where('action', 'created')
        ->firstOrFail();
    $itemLog = ActivityLog::query()
        ->where('subject_type', 'ItemResep')
        ->where('action', 'created')
        ->firstOrFail();

    expect($createdLog->user_id)->toBe($doctor->id)
        ->and($createdLog->changes['status'])->toBe([
            'old' => null,
            'new' => Resep::STATUS_MENUNGGU,
        ])
        ->and($itemLog->changes['fields'])->toContain('obat_id', 'jumlah', 'aturan_pakai')
        ->and(json_encode($itemLog->changes))->not->toContain($medicine->nama, $dosage);

    $this->actingAs($pharmacist)
        ->patch(route('farmasi.resep.update-status', $prescription), [
            'status' => Resep::STATUS_DIRACIK,
        ])
        ->assertSessionHas('success');
    $this->patch(route('farmasi.resep.update-status', $prescription), [
        'status' => Resep::STATUS_SIAP_DIAMBIL,
    ])->assertSessionHas('success');
    $this->patch(route('farmasi.resep.update-status', $prescription), [
        'status' => Resep::STATUS_SELESAI,
    ])->assertSessionHas('success');

    $dispenseLog = ActivityLog::query()
        ->where('subject_type', 'Resep')
        ->where('subject_id', $prescription->id)
        ->where('action', 'updated')
        ->latest('id')
        ->firstOrFail();

    expect($dispenseLog->user_id)->toBe($pharmacist->id)
        ->and($dispenseLog->changes['status'])->toBe([
            'old' => Resep::STATUS_SIAP_DIAMBIL,
            'new' => Resep::STATUS_SELESAI,
        ])
        ->and(json_encode($dispenseLog->changes))->not->toContain($medicine->nama, $dosage);
});

test('status changes are logged and deleting or rolling back audited records does not retain personal values', function () {
    $staff = Staff::factory()->create();
    $petugas = accessAccountForTest('petugas');
    $visit = auditVisitForTest($staff, Pendaftaran::STATUS_MENUNGGU_VERIFIKASI);

    $this->actingAs($petugas)
        ->post(route('petugas.pendaftaran.approve', $visit))
        ->assertSessionHas('success');

    $approvalLog = ActivityLog::query()
        ->where('subject_type', 'Pendaftaran')
        ->where('subject_id', $visit->id)
        ->where('action', 'updated')
        ->firstOrFail();

    expect($approvalLog->user_id)->toBe($petugas->id)
        ->and($approvalLog->changes['status'])->toBe([
            'old' => Pendaftaran::STATUS_MENUNGGU_VERIFIKASI,
            'new' => Pendaftaran::STATUS_DISETUJUI,
        ])
        ->and($approvalLog->changes['fields'])->toContain('status');

    $patient = Pasien::query()->create([
        'nama' => 'Pasien yang Dihapus',
        'tgl_lahir' => '1990-01-15',
        'jenis_kelamin' => 'L',
        'no_hp' => '081234567899',
        'alamat' => 'Alamat untuk penghapusan',
        'staff_id' => $staff->id,
    ]);
    $patientId = $patient->id;
    $patient->delete();

    $deleteLog = ActivityLog::query()
        ->where('subject_type', 'Pasien')
        ->where('subject_id', $patientId)
        ->where('action', 'deleted')
        ->firstOrFail();

    expect($deleteLog->changes['fields'])->toContain('nama', 'no_hp')
        ->and(json_encode($deleteLog->changes))->not->toContain('Pasien yang Dihapus')
        ->and(json_encode($deleteLog->changes))->not->toContain('081234567899');

    $activityCount = ActivityLog::query()->count();

    try {
        DB::transaction(function (): void {
            Pasien::query()->create([
                'nama' => 'Pasien Transaksi Gagal',
                'tgl_lahir' => '1990-01-15',
                'jenis_kelamin' => 'L',
                'no_hp' => '081234567898',
                'alamat' => 'Alamat transaksi gagal',
                'staff_id' => Staff::factory()->create()->id,
            ]);

            throw new RuntimeException('rollback audit transaction');
        });
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('rollback audit transaction');
    }

    $this->assertDatabaseCount('activity_logs', $activityCount);
    $this->assertDatabaseMissing('pasiens', ['no_hp' => '081234567898']);
});
