<?php

use App\Models\Pasien;
use App\Models\Pendaftaran;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pendaftaranPayload(Staff $staff, string $tanggal): array
{
    return [
        'nama' => 'Pasien Uji',
        'tgl_lahir' => '1990-01-15',
        'jenis_kelamin' => 'P',
        'no_hp' => '081234567890',
        'alamat' => 'Jalan Uji Nomor 1',
        'staff_id' => $staff->id,
        'tanggal_kunjungan' => $tanggal,
    ];
}

function userForRole(string $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();

    return $user;
}

function createPendaftaranForTest(Staff $staff, string $tanggal, array $attributes = []): Pendaftaran
{
    $pasien = Pasien::query()->create([
        'nama' => fake()->name(),
        'tgl_lahir' => '1990-01-15',
        'jenis_kelamin' => 'P',
        'no_hp' => fake()->unique()->numerify('08##########'),
        'alamat' => 'Jalan Uji Nomor 1',
        'staff_id' => $staff->id,
    ]);

    return $pasien->pendaftarans()->create(array_merge([
        'staff_id' => $staff->id,
        'tanggal_kunjungan' => $tanggal,
        'jam' => $staff->jam,
        'status' => Pendaftaran::STATUS_MENUNGGU_VERIFIKASI,
    ], $attributes));
}

test('public registration creates a patient and a pending appointment using the doctor schedule', function () {
    $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $staff = Staff::factory()->create([
        'nama' => 'Dokter Uji',
        'hari' => $dayNames[today()->isoWeekday()],
        'jam' => '09:30:00',
    ]);

    $this->get(route('pendaftaran.create'))
        ->assertOk()
        ->assertSee('Dokter Uji')
        ->assertSee('09:30');

    $this->post(route('pendaftaran.store'), pendaftaranPayload($staff, today()->toDateString()))
        ->assertRedirect(route('pendaftaran.create'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pasiens', [
        'nama' => 'Pasien Uji',
        'staff_id' => $staff->id,
    ]);
    $this->assertDatabaseHas('pendaftarans', [
        'staff_id' => $staff->id,
        'jam' => '09:30:00',
        'status' => Pendaftaran::STATUS_MENUNGGU_VERIFIKASI,
        'nomor_antrean' => null,
    ]);
    expect(Pendaftaran::query()->firstOrFail()->tanggal_kunjungan->toDateString())
        ->toBe(today()->toDateString());
});

test('registration rejects a date when the doctor does not practice that day', function () {
    $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $doctorDay = ($todayDay = today()->isoWeekday()) === 7 ? 1 : $todayDay + 1;
    $staff = Staff::factory()->create(['hari' => $dayNames[$doctorDay]]);

    $this->post(route('pendaftaran.store'), pendaftaranPayload($staff, today()->toDateString()))
        ->assertInvalid(['tanggal_kunjungan' => 'Dokter tersebut hanya praktik']);

    $this->assertDatabaseCount('pasiens', 0);
    $this->assertDatabaseCount('pendaftarans', 0);
});

test('duplicate pending registration for the same patient and doctor is rejected', function () {
    $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $staff = Staff::factory()->create(['hari' => $dayNames[today()->isoWeekday()]]);
    $payload = pendaftaranPayload($staff, today()->toDateString());

    $this->post(route('pendaftaran.store'), $payload)->assertSessionHas('success');
    $this->post(route('pendaftaran.store'), $payload)
        ->assertInvalid(['tanggal_kunjungan' => 'Pendaftaran untuk pasien dan dokter ini']);

    $this->assertDatabaseCount('pasiens', 1);
    $this->assertDatabaseCount('pendaftarans', 1);
});

test('only petugas can open registration verification and queue pages', function () {
    $this->get(route('petugas.pendaftaran.index'))->assertRedirect(route('login'));
    $this->get(route('petugas.antrean.pasien'))->assertRedirect(route('login'));

    $pasienUser = userForRole('pasien');

    $this->actingAs($pasienUser)
        ->get(route('petugas.pendaftaran.index'))
        ->assertForbidden();

    $petugas = User::factory()->create([
        'name' => 'Petugas Akun Uji',
        'email' => 'petugas-akun@example.test',
    ]);
    $petugas->forceFill(['role' => 'petugas'])->save();

    $this->actingAs($petugas)
        ->get(route('petugas.pendaftaran.index'))
        ->assertOk();

    $this->get(route('petugas.antrean.pasien'))->assertOk();
});

test('petugas approval assigns sequential queue numbers and records verifier', function () {
    $petugas = User::factory()->create([
        'name' => 'Petugas Akun Uji',
        'email' => 'petugas-akun@example.test',
    ]);
    $petugas->forceFill(['role' => 'petugas'])->save();
    $staff = Staff::factory()->create();
    $first = createPendaftaranForTest($staff, today()->toDateString());
    $second = createPendaftaranForTest($staff, today()->toDateString());

    $this->actingAs($petugas)
        ->post(route('petugas.pendaftaran.approve', $first))
        ->assertSessionHas('success');
    $this->actingAs($petugas)
        ->post(route('petugas.pendaftaran.approve', $second))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftarans', [
        'id' => $first->id,
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
        'diverifikasi_oleh' => $petugas->id,
    ]);
    $this->assertDatabaseHas('pendaftarans', [
        'id' => $second->id,
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 2,
    ]);

    $this->actingAs($petugas)
        ->get(route('petugas.antrean.pasien'))
        ->assertOk()
        ->assertSee($first->pasien->nama)
        ->assertSee('0001')
        ->assertSee('0002');
});

test('petugas rejection requires a reason and stores the verifier', function () {
    $petugas = userForRole('petugas');
    $staff = Staff::factory()->create();
    $pendaftaran = createPendaftaranForTest($staff, today()->toDateString());

    $this->actingAs($petugas)
        ->post(route('petugas.pendaftaran.reject', $pendaftaran), ['alasan_penolakan' => ''])
        ->assertInvalid(['alasan_penolakan']);

    $this->actingAs($petugas)
        ->post(route('petugas.pendaftaran.reject', $pendaftaran), [
            'alasan_penolakan' => 'Data jadwal perlu diperbaiki.',
        ])
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftarans', [
        'id' => $pendaftaran->id,
        'status' => Pendaftaran::STATUS_DITOLAK,
        'alasan_penolakan' => 'Data jadwal perlu diperbaiki.',
        'diverifikasi_oleh' => $petugas->id,
        'nomor_antrean' => null,
    ]);
});

test('petugas can move an approved queue item through service and completion', function () {
    $petugas = userForRole('petugas');
    $staff = Staff::factory()->create();
    $pendaftaran = createPendaftaranForTest($staff, today()->toDateString(), [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
    ]);

    $this->actingAs($petugas)
        ->patch(route('petugas.antrean.update-status', $pendaftaran), [
            'status' => Pendaftaran::STATUS_SELESAI,
        ])
        ->assertInvalid(['status' => 'Perubahan status antrean tidak valid.']);

    $this->patch(route('petugas.antrean.update-status', $pendaftaran), [
        'status' => Pendaftaran::STATUS_DILAYANI,
    ])->assertSessionHas('success');

    $this->patch(route('petugas.antrean.update-status', $pendaftaran), [
        'status' => Pendaftaran::STATUS_SELESAI,
    ])->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftarans', [
        'id' => $pendaftaran->id,
        'status' => Pendaftaran::STATUS_SELESAI,
    ]);
});

test('petugas login rejects non-petugas accounts and authenticates a petugas', function () {
    $regularUser = userForRole('pasien');

    $this->post(route('login'), [
        'email' => $regularUser->email,
        'password' => 'password',
    ])->assertInvalid(['email']);

    $petugas = User::factory()->create([
        'name' => 'Petugas Login Uji',
        'email' => 'petugas-login@example.test',
    ]);
    $petugas->forceFill(['role' => 'petugas'])->save();

    $this->post(route('login'), [
        'email' => $petugas->email,
        'password' => 'password',
    ])->assertRedirect(route('petugas.pendaftaran.index'));

    $this->assertAuthenticatedAs($petugas);
    $this->get(route('petugas.pendaftaran.index'))
        ->assertOk()
        ->assertSee('Petugas Login Uji')
        ->assertSee('petugas-login@example.test')
        ->assertSee('Petugas');

    $this->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
