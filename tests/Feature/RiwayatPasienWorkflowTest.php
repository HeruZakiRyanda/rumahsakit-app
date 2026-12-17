<?php

use App\Models\ActivityLog;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pendaftaran;
use App\Models\Resep;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function historyUserForTest(string $role, ?Staff $staff = null): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => $role,
        'staff_id' => $staff?->id,
    ])->save();

    return $user;
}

function historyPatientForTest(Staff $staff, string $name, string $identityNumber): Pasien
{
    return Pasien::query()->create([
        'nama' => $name,
        'no_identitas' => $identityNumber,
        'tgl_lahir' => '1990-01-15',
        'jenis_kelamin' => 'P',
        'no_hp' => fake()->unique()->numerify('08##########'),
        'alamat' => 'Alamat untuk pengujian',
        'staff_id' => $staff->id,
    ]);
}

function historyVisitForTest(
    Pasien $pasien,
    Staff $staff,
    string $status = Pendaftaran::STATUS_SELESAI,
    ?string $date = null,
): Pendaftaran {
    return $pasien->pendaftarans()->create([
        'staff_id' => $staff->id,
        'tanggal_kunjungan' => $date ?? today()->toDateString(),
        'jam' => $staff->jam,
        'status' => $status,
        'nomor_antrean' => 1,
        'status_token' => Str::random(64),
    ]);
}

test('petugas searches by NIK without putting it in the URL and patient results paginate', function () {
    $petugas = historyUserForTest('petugas');
    $staff = Staff::factory()->create();
    $patient = historyPatientForTest($staff, 'Pasien Identitas', '1234567890123456');

    for ($index = 1; $index <= 17; $index++) {
        historyPatientForTest(
            $staff,
            sprintf('Pasien Paginasi %02d', $index),
            sprintf('%016d', 2000000000000000 + $index),
        );
    }

    $searchResponse = $this->actingAs($petugas)->post(route('petugas.pasien.search'), [
        'q' => '1234567890123456',
    ]);

    $searchResponse->assertRedirect(route('petugas.pasien.index'));
    expect($searchResponse->headers->get('Location'))->not->toContain('1234567890123456');
    $searchResponse->assertSessionHas(
        "patient_history_search.petugas.{$petugas->id}",
        '1234567890123456',
    );

    $this->get(route('petugas.pasien.index'))
        ->assertOk()
        ->assertSee($patient->nama)
        ->assertSee('**** **** **** 3456');

    $this->post(route('petugas.pasien.search'), ['q' => 'Pasien Paginasi'])
        ->assertRedirect(route('petugas.pasien.index'));

    $this->get(route('petugas.pasien.index'))
        ->assertOk()
        ->assertSee('Pasien Paginasi 01')
        ->assertSee('Pasien Paginasi 15')
        ->assertDontSee('Pasien Paginasi 16')
        ->assertSee('page=2');

    $this->post(route('petugas.pasien.search'), ['q' => 'Pasien%'])
        ->assertRedirect(route('petugas.pasien.index'));

    $this->get(route('petugas.pasien.index'))
        ->assertOk()
        ->assertSee('Pasien tidak ditemukan.')
        ->assertDontSee('Pasien Paginasi 01');
});

test('doctors only search and see visits assigned to them while petugas can view full patient history', function () {
    $this->travelTo(now()->startOfDay());

    $doctorStaff = Staff::factory()->create(['nama' => 'Dokter Riwayat A']);
    $otherStaff = Staff::factory()->create(['nama' => 'Dokter Riwayat B']);
    $doctor = historyUserForTest('dokter', $doctorStaff);
    $otherDoctor = historyUserForTest('dokter', $otherStaff);
    $petugas = historyUserForTest('petugas');
    $pasien = historyPatientForTest($doctorStaff, 'Pasien Riwayat Bersama', '1111222233334444');
    $visitForDoctor = historyVisitForTest(
        $pasien,
        $doctorStaff,
        date: today()->subDay()->toDateString(),
    );
    $visitForOtherDoctor = historyVisitForTest(
        $pasien,
        $otherStaff,
        date: today()->toDateString(),
    );
    $visitForDoctor->pemeriksaan()->create([
        'keluhan' => 'Keluhan khusus dokter A',
        'diagnosis' => 'Diagnosis khusus dokter A',
    ]);
    $visitForOtherDoctor->pemeriksaan()->create([
        'keluhan' => 'Keluhan khusus dokter B',
        'diagnosis' => 'Diagnosis khusus dokter B',
    ]);
    $obat = Obat::query()->create([
        'nama' => 'Obat Riwayat',
        'satuan' => 'tablet',
        'stok' => 5,
        'aktif' => true,
    ]);
    $resep = Resep::query()->create([
        'pendaftaran_id' => $visitForDoctor->id,
        'dokter_id' => $doctor->id,
        'status' => Resep::STATUS_DIRACIK,
    ]);
    $resep->items()->create([
        'obat_id' => $obat->id,
        'jumlah' => 2,
        'aturan_pakai' => 'Satu kali sehari',
    ]);

    $this->actingAs($doctor)
        ->post(route('dokter.pasien.search'), ['q' => 'Pasien Riwayat Bersama'])
        ->assertRedirect(route('dokter.pasien.index'));

    $this->get(route('dokter.pasien.index'))
        ->assertOk()
        ->assertSee('Pasien Riwayat Bersama')
        ->assertSee('1');

    $this->get(route('dokter.pasien.show', $pasien))
        ->assertOk()
        ->assertSee('Dokter Riwayat A')
        ->assertSee('Keluhan khusus dokter A')
        ->assertSee('Diagnosis khusus dokter A')
        ->assertSee('Obat Riwayat')
        ->assertSee('Diracik')
        ->assertDontSee('1111222233334444')
        ->assertDontSee('Dokter Riwayat B')
        ->assertDontSee('Keluhan khusus dokter B')
        ->assertDontSee('Diagnosis khusus dokter B');

    $otherOnlyPatient = historyPatientForTest($otherStaff, 'Pasien Dokter Lain', '5555666677778888');
    historyVisitForTest(
        $otherOnlyPatient,
        $otherStaff,
        date: today()->addDay()->toDateString(),
    );

    $this->get(route('dokter.pasien.show', $otherOnlyPatient))
        ->assertNotFound();

    $this->actingAs($doctor)
        ->post(route('dokter.pasien.search'), ['q' => 'Pasien Dokter Lain'])
        ->assertRedirect(route('dokter.pasien.index'));

    $this->get(route('dokter.pasien.index'))
        ->assertOk()
        ->assertDontSee('Lihat riwayat')
        ->assertSee('Pasien tidak ditemukan.');

    $this->actingAs($otherDoctor)
        ->get(route('dokter.pasien.show', $pasien))
        ->assertOk()
        ->assertSee('Dokter Riwayat B')
        ->assertDontSee('Dokter Riwayat A');

    $this->actingAs($petugas)
        ->get(route('petugas.pasien.show', $pasien))
        ->assertOk()
        ->assertSee('Keluhan khusus dokter A')
        ->assertSee('Keluhan khusus dokter B');

    $this->actingAs(historyUserForTest('farmasi'))
        ->get(route('petugas.pasien.index'))
        ->assertForbidden();
});

test('assigned doctor can record examination data and audit logs omit clinical values', function () {
    $this->travelTo(now()->startOfDay());

    $staff = Staff::factory()->create();
    $doctor = historyUserForTest('dokter', $staff);
    $otherDoctor = historyUserForTest('dokter', Staff::factory()->create());
    $petugas = historyUserForTest('petugas');
    $pasien = historyPatientForTest($staff, 'Pasien Catatan', '9999888877776666');
    $visit = historyVisitForTest($pasien, $staff, Pendaftaran::STATUS_DILAYANI);

    $this->actingAs($doctor)
        ->get(route('dokter.pemeriksaan.edit', $visit))
        ->assertOk()
        ->assertSee('Catat pemeriksaan');

    $this->put(route('dokter.pemeriksaan.update', $visit), [])
        ->assertInvalid([
            'keluhan' => 'Keluhan pasien wajib diisi.',
            'diagnosis' => 'Diagnosis wajib diisi.',
        ]);
    $this->assertDatabaseCount('pemeriksaans', 0);

    $complaint = '<script>alert("riwayat")</script>';
    $diagnosis = 'Diagnosis sensitif contoh';

    $this->put(route('dokter.pemeriksaan.update', $visit), [
        'keluhan' => $complaint,
        'diagnosis' => $diagnosis,
    ])->assertRedirect(route('dokter.pasien.show', $pasien))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pemeriksaans', [
        'pendaftaran_id' => $visit->id,
        'keluhan' => $complaint,
        'diagnosis' => $diagnosis,
    ]);

    $this->get(route('dokter.pasien.show', $pasien))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert', false)
        ->assertDontSee('<script>alert', false);

    $createLog = ActivityLog::query()
        ->where('subject_type', 'Pemeriksaan')
        ->where('action', 'created')
        ->firstOrFail();

    expect($createLog->user_id)->toBe($doctor->id)
        ->and($createLog->changes['fields'])->toContain('keluhan', 'diagnosis')
        ->and(json_encode($createLog->changes))->not->toContain($complaint)
        ->and(json_encode($createLog->changes))->not->toContain($diagnosis);

    $this->put(route('dokter.pemeriksaan.update', $visit), [
        'keluhan' => 'Keluhan diperbarui',
        'diagnosis' => 'Diagnosis diperbarui',
    ])->assertSessionHas('success');

    $this->get(route('dokter.pasien.show', $pasien))
        ->assertOk()
        ->assertSee('Keluhan diperbarui')
        ->assertSee('Diagnosis diperbarui');

    $updateLog = ActivityLog::query()
        ->where('subject_type', 'Pemeriksaan')
        ->where('action', 'updated')
        ->firstOrFail();

    expect($updateLog->changes['fields'])->toContain('keluhan', 'diagnosis')
        ->and(json_encode($updateLog->changes))->not->toContain('Keluhan diperbarui')
        ->and(json_encode($updateLog->changes))->not->toContain('Diagnosis diperbarui');

    $this->actingAs($otherDoctor)
        ->get(route('dokter.pemeriksaan.edit', $visit))
        ->assertNotFound();

    $this->actingAs($petugas)
        ->put(route('dokter.pemeriksaan.update', $visit), [
            'keluhan' => 'Tidak berwenang',
            'diagnosis' => 'Tidak berwenang',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('pemeriksaans', [
        'pendaftaran_id' => $visit->id,
        'keluhan' => 'Keluhan diperbarui',
        'diagnosis' => 'Diagnosis diperbarui',
    ]);
});
