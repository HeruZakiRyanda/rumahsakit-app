<?php

use App\Models\Pasien;
use App\Models\Pendaftaran;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createQueueUserForDisplayTest(string $role, ?Staff $staff = null): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => $role,
        'staff_id' => $staff?->id,
    ])->save();

    return $user;
}

function createQueueVisitForDisplayTest(Staff $staff, string $tanggal, array $attributes = []): Pendaftaran
{
    $pasien = Pasien::query()->create([
        'nama' => 'Pasien Privasi '.fake()->unique()->numerify('###'),
        'tgl_lahir' => '1991-04-12',
        'jenis_kelamin' => 'L',
        'no_hp' => fake()->unique()->numerify('08##########'),
        'alamat' => 'Jalan Rahasia Klinik',
        'staff_id' => $staff->id,
    ]);

    return $pasien->pendaftarans()->create(array_merge([
        'staff_id' => $staff->id,
        'tanggal_kunjungan' => $tanggal,
        'jam' => $staff->jam,
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'status_token' => Str::random(64),
    ], $attributes));
}

test('public queue display shows current and up to five next numbers without patient PII or action urls', function () {
    $this->travelTo(now()->startOfDay());

    $today = today()->toDateString();
    $tomorrow = today()->addDay()->toDateString();
    $doctorA = Staff::factory()->create(['nama' => 'dr. Aisyah', 'posisi' => 'Dokter']);
    $doctorB = Staff::factory()->create(['nama' => 'dr. Budi', 'posisi' => 'Dokter']);
    Staff::factory()->create(['nama' => 'Perawat Non Dokter', 'posisi' => 'Perawat']);

    $servingVisit = createQueueVisitForDisplayTest($doctorA, $today, [
        'status' => Pendaftaran::STATUS_DILAYANI,
        'nomor_antrean' => 1,
    ]);

    foreach (range(2, 7) as $number) {
        createQueueVisitForDisplayTest($doctorA, $today, [
            'status' => Pendaftaran::STATUS_DISETUJUI,
            'nomor_antrean' => $number,
        ]);
    }

    createQueueVisitForDisplayTest($doctorA, $today, [
        'status' => Pendaftaran::STATUS_MENUNGGU_VERIFIKASI,
        'nomor_antrean' => 8,
    ]);
    createQueueVisitForDisplayTest($doctorA, $tomorrow, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 9,
    ]);
    createQueueVisitForDisplayTest($doctorB, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
    ]);

    $this->get(route('antrean.display'))
        ->assertOk()
        ->assertSee('Layar Antrean')
        ->assertSee('Antrean Klinik Hari Ini')
        ->assertSee('data-display-mode="true"', false)
        ->assertSee(route('antrean.display.snapshot'), false);

    $snapshotResponse = $this->getJson(route('antrean.display.snapshot'))
        ->assertOk()
        ->assertJsonCount(2, 'queues')
        ->assertJsonPath('queues.0.doctor_name', 'dr. Aisyah')
        ->assertJsonPath('queues.0.current_number', 1)
        ->assertJsonPath('queues.0.current_numbers', [1])
        ->assertJsonPath('queues.0.next_numbers', [2, 3, 4, 5, 6])
        ->assertJsonPath('queues.1.doctor_name', 'dr. Budi')
        ->assertJsonPath('queues.1.current_number', null)
        ->assertJsonPath('queues.1.next_numbers', [1])
        ->assertJsonMissingPath('queues.0.call_next_url')
        ->assertJsonMissingPath('queues.0.finish_url')
        ->assertJsonMissingPath('queues.0.examination_url')
        ->assertDontSee($servingVisit->pasien->nama)
        ->assertDontSee($servingVisit->pasien->no_hp)
        ->assertDontSee('Perawat Non Dokter')
        ->assertDontSee('pasien_id');

    expect($snapshotResponse->headers->get('Cache-Control'))->toContain('no-store');
});

test('petugas can call next and finish queue items via ajax json without exposing patient names', function () {
    $this->travelTo(now()->startOfDay());

    $today = today()->toDateString();
    $petugas = createQueueUserForDisplayTest('petugas');
    $doctor = Staff::factory()->create(['nama' => 'dr. Citra', 'posisi' => 'Dokter']);

    $first = createQueueVisitForDisplayTest($doctor, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
    ]);
    $second = createQueueVisitForDisplayTest($doctor, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 2,
    ]);

    $this->actingAs($petugas)
        ->getJson(route('petugas.antrean.snapshot'))
        ->assertOk()
        ->assertJsonPath('summary.waiting', 2)
        ->assertJsonPath('summary.serving', 0)
        ->assertJsonPath('summary.completed', 0)
        ->assertJsonPath('queues.0.call_next_enabled', true)
        ->assertJsonPath('queues.0.next_numbers', [1, 2])
        ->assertDontSee($first->pasien->nama);

    $this->actingAs($petugas)
        ->postJson(route('petugas.antrean.call-next', $doctor))
        ->assertOk()
        ->assertJsonPath('message', 'Nomor antrean 001 dipanggil.')
        ->assertJsonPath('queue_number', 1)
        ->assertJsonPath('queues.0.current_number', 1)
        ->assertJsonPath('queues.0.next_numbers', [2])
        ->assertJsonPath('queues.0.call_next_enabled', false)
        ->assertJsonPath('queues.0.finish_url', route('petugas.antrean.update-status', $first))
        ->assertJsonPath('summary.waiting', 1)
        ->assertJsonPath('summary.serving', 1)
        ->assertJsonPath('summary.completed', 0)
        ->assertDontSee($first->pasien->nama);

    $this->actingAs($petugas)
        ->postJson(route('petugas.antrean.call-next', $doctor))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'queue' => 'Selesaikan pasien yang sedang dilayani sebelum memanggil berikutnya.',
        ]);

    $this->actingAs($petugas)
        ->patchJson(route('petugas.antrean.update-status', $first), [
            'status' => Pendaftaran::STATUS_SELESAI,
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Pemeriksaan ditandai selesai.')
        ->assertJsonPath('queues.0.current_number', null)
        ->assertJsonPath('queues.0.next_numbers', [2])
        ->assertJsonPath('queues.0.call_next_enabled', true)
        ->assertJsonPath('summary.waiting', 1)
        ->assertJsonPath('summary.serving', 0)
        ->assertJsonPath('summary.completed', 1);

    $this->assertDatabaseHas('pendaftarans', [
        'id' => $first->id,
        'status' => Pendaftaran::STATUS_SELESAI,
    ]);
    $this->assertDatabaseHas('pendaftarans', [
        'id' => $second->id,
        'status' => Pendaftaran::STATUS_DISETUJUI,
    ]);
});

test('doctor snapshot includes examination link when serving and supports ajax call next and finish', function () {
    $this->travelTo(now()->startOfDay());

    $today = today()->toDateString();
    $doctorStaff = Staff::factory()->create(['nama' => 'dr. Dani', 'posisi' => 'Dokter']);
    $otherDoctorStaff = Staff::factory()->create(['nama' => 'dr. Eka', 'posisi' => 'Dokter']);
    $doctor = createQueueUserForDisplayTest('dokter', $doctorStaff);

    $ownVisit = createQueueVisitForDisplayTest($doctorStaff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
    ]);
    $otherVisit = createQueueVisitForDisplayTest($otherDoctorStaff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
    ]);

    $this->actingAs($doctor)
        ->getJson(route('dokter.antrean.snapshot'))
        ->assertOk()
        ->assertJsonCount(1, 'queues')
        ->assertJsonPath('queues.0.examination_url', null)
        ->assertJsonPath('queues.0.call_next_enabled', true)
        ->assertDontSee('dr. Eka');

    $this->actingAs($doctor)
        ->postJson(route('dokter.antrean.call-next'))
        ->assertOk()
        ->assertJsonPath('message', 'Nomor antrean 001 dipanggil.')
        ->assertJsonPath('queues.0.current_number', 1)
        ->assertJsonPath('queues.0.examination_url', route('dokter.pemeriksaan.edit', $ownVisit))
        ->assertJsonPath('queues.0.finish_url', route('dokter.antrean.update-status', $ownVisit));

    $this->actingAs($doctor)
        ->patchJson(route('dokter.antrean.update-status', $otherVisit), [
            'status' => Pendaftaran::STATUS_SELESAI,
        ])
        ->assertNotFound();

    $this->actingAs($doctor)
        ->patchJson(route('dokter.antrean.update-status', $ownVisit), [
            'status' => Pendaftaran::STATUS_SELESAI,
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Pemeriksaan ditandai selesai.')
        ->assertJsonPath('queues.0.current_number', null)
        ->assertJsonPath('queues.0.examination_url', null)
        ->assertJsonPath('queues.0.call_next_enabled', false);

    $this->actingAs($doctor)
        ->postJson(route('dokter.antrean.call-next'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'queue' => 'Tidak ada pasien menunggu untuk dipanggil.',
        ]);
});
