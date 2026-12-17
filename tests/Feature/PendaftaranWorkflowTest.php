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
        'no_identitas' => '1234567890123456',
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

    $response = $this->post(route('pendaftaran.store'), pendaftaranPayload($staff, today()->toDateString()));
    $pendaftaran = Pendaftaran::query()->firstOrFail();

    $response->assertRedirect(route('pendaftaran.status', $pendaftaran->status_token))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pasiens', [
        'nama' => 'Pasien Uji',
        'no_identitas' => '1234567890123456',
        'staff_id' => $staff->id,
    ]);
    $this->assertDatabaseHas('pendaftarans', [
        'staff_id' => $staff->id,
        'jam' => '09:30:00',
        'status' => Pendaftaran::STATUS_MENUNGGU_VERIFIKASI,
        'nomor_antrean' => 1,
        'status_token' => $pendaftaran->status_token,
    ]);
    expect(Pendaftaran::query()->firstOrFail()->tanggal_kunjungan->toDateString())
        ->toBe(today()->toDateString());

    $this->get(route('pendaftaran.status', $pendaftaran->status_token))
        ->assertOk()
        ->assertSee('001')
        ->assertSee('Menunggu verifikasi')
        ->assertSee('Antrean Saya');
});

test('public registration requires a 16-digit NIK before creating patient or appointment records', function () {
    $this->travelTo(now()->startOfDay());

    $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $staff = Staff::factory()->create([
        'hari' => $dayNames[today()->isoWeekday()],
    ]);
    $payload = pendaftaranPayload($staff, today()->toDateString());
    $payload['no_identitas'] = '12345';

    $this->post(route('pendaftaran.store'), $payload)
        ->assertInvalid(['no_identitas' => 'NIK harus terdiri dari 16 angka.']);

    $this->assertDatabaseCount('pasiens', 0);
    $this->assertDatabaseCount('pendaftarans', 0);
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

test('public registration assigns the next number for the same doctor and visit date', function () {
    $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $staff = Staff::factory()->create(['hari' => $dayNames[today()->isoWeekday()]]);
    $firstPayload = pendaftaranPayload($staff, today()->toDateString());
    $secondPayload = array_merge($firstPayload, [
        'nama' => 'Pasien Uji Kedua',
        'no_identitas' => '1234567890123457',
        'no_hp' => '081234567891',
    ]);

    $this->post(route('pendaftaran.store'), $firstPayload)->assertSessionHas('success');
    $this->post(route('pendaftaran.store'), $secondPayload)->assertSessionHas('success');

    expect(
        Pendaftaran::query()->orderBy('nomor_antrean')->pluck('nomor_antrean')->all()
    )->toBe([1, 2]);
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
    $this->travelTo(now()->startOfDay());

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
        ->assertSee('001')
        ->assertSee('002');

    $this->get(route('petugas.antrean.snapshot'))
        ->assertOk()
        ->assertJsonCount(1, 'queues')
        ->assertJsonPath('queues.0.current_number', null)
        ->assertJsonPath('queues.0.next_numbers', [1, 2])
        ->assertDontSee($first->pasien->nama);
});

test('patient status link shows a reserved number before verification and enters the queue after approval', function () {
    $this->travelTo(now()->startOfDay());

    $petugas = userForRole('petugas');
    $staff = Staff::factory()->create();
    $pendaftaran = createPendaftaranForTest($staff, today()->toDateString(), [
        'nomor_antrean' => 4,
        'status_token' => str_repeat('a', 64),
    ]);

    $this->get(route('pendaftaran.status', $pendaftaran->status_token))
        ->assertOk()
        ->assertSee('004')
        ->assertSee('Menunggu verifikasi')
        ->assertSee('Anda akan masuk ke antrean pemeriksaan setelah petugas');

    $this->actingAs($petugas)
        ->get(route('petugas.pendaftaran.index'))
        ->assertOk()
        ->assertSee('004');

    $this->get(route('petugas.antrean.pasien'))
        ->assertOk()
        ->assertDontSee($pendaftaran->pasien->nama);

    $this->post(route('petugas.pendaftaran.approve', $pendaftaran))
        ->assertSessionHas('success');

    $this->get(route('pendaftaran.status', $pendaftaran->status_token))
        ->assertOk()
        ->assertSee('004')
        ->assertSee('Masuk antrean pemeriksaan')
        ->assertSee('Panggilan antrean')
        ->assertSee('data-queue-board', false);

    $this->get(route('petugas.antrean.pasien'))
        ->assertOk()
        ->assertSee($pendaftaran->pasien->nama)
        ->assertSee('004');
});

test('patient queue only shows verified appointments for the same doctor and visit date', function () {
    $this->travelTo(now()->startOfDay());

    $staff = Staff::factory()->create();
    $otherStaff = Staff::factory()->create();
    $today = today()->toDateString();
    $tomorrow = today()->addDay()->toDateString();

    $pendaftaran = createPendaftaranForTest($staff, $today, [
        'nomor_antrean' => 5,
        'status_token' => str_repeat('c', 64),
    ]);
    $sameDoctorQueue = createPendaftaranForTest($staff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
        'status_token' => str_repeat('d', 64),
    ]);
    createPendaftaranForTest($staff, $today, [
        'status' => Pendaftaran::STATUS_DILAYANI,
        'nomor_antrean' => 2,
        'status_token' => str_repeat('e', 64),
    ]);
    createPendaftaranForTest($staff, $today, [
        'nomor_antrean' => 6,
        'status_token' => str_repeat('f', 64),
    ]);
    createPendaftaranForTest($otherStaff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 7,
        'status_token' => str_repeat('g', 64),
    ]);
    createPendaftaranForTest($staff, $tomorrow, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 8,
        'status_token' => str_repeat('h', 64),
    ]);

    $this->get(route('pendaftaran.status', $pendaftaran->status_token))
        ->assertOk()
        ->assertSee('data-queue-board', false);

    $this->get(route('pendaftaran.snapshot', $pendaftaran->status_token))
        ->assertOk()
        ->assertJsonPath('queues.0.current_number', 2)
        ->assertJsonPath('queues.0.next_numbers', [1])
        ->assertDontSee($sameDoctorQueue->pasien->nama)
        ->assertDontSee('007')
        ->assertDontSee('008');
});

test('patient snapshot exposes only the current and next five numbers for its doctor and date', function () {
    $this->travelTo(now()->startOfDay());

    $staff = Staff::factory()->create(['nama' => 'Dokter Snapshot']);
    $otherStaff = Staff::factory()->create(['nama' => 'Dokter Lain Snapshot']);
    $today = today()->toDateString();
    $tomorrow = today()->addDay()->toDateString();

    $patientVisit = createPendaftaranForTest($staff, $today, [
        'status' => Pendaftaran::STATUS_DILAYANI,
        'nomor_antrean' => 1,
        'status_token' => str_repeat('j', 64),
    ]);
    createPendaftaranForTest($staff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 2,
        'status_token' => str_repeat('k', 64),
    ]);
    createPendaftaranForTest($staff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 3,
        'status_token' => str_repeat('l', 64),
    ]);
    createPendaftaranForTest($staff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 4,
        'status_token' => str_repeat('m', 64),
    ]);
    createPendaftaranForTest($staff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 5,
        'status_token' => str_repeat('n', 64),
    ]);
    createPendaftaranForTest($staff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 6,
        'status_token' => str_repeat('q', 64),
    ]);
    createPendaftaranForTest($staff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 7,
        'status_token' => str_repeat('r', 64),
    ]);
    createPendaftaranForTest($otherStaff, $today, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 8,
        'status_token' => str_repeat('o', 64),
    ]);
    createPendaftaranForTest($staff, $tomorrow, [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 9,
        'status_token' => str_repeat('p', 64),
    ]);

    $this->get(route('pendaftaran.status', $patientVisit->status_token))
        ->assertOk()
        ->assertSee('data-snapshot-url', false);

    $this->get(route('pendaftaran.snapshot', $patientVisit->status_token))
        ->assertOk()
        ->assertJsonPath('queues.0.doctor_name', 'Dokter Snapshot')
        ->assertJsonPath('queues.0.current_number', 1)
        ->assertJsonPath('queues.0.current_numbers', [1])
        ->assertJsonPath('queues.0.next_numbers', [2, 3, 4, 5, 6])
        ->assertJsonPath('queues.0.patient_number', 1)
        ->assertJsonPath('queues.0.patient_status_label', 'Sedang diperiksa')
        ->assertDontSee($patientVisit->pasien->nama)
        ->assertDontSee('Dokter Lain Snapshot')
        ->assertDontSee('pasien_id');
});

test('patient status link returns not found for an invalid token and escapes rejection details', function () {
    $staff = Staff::factory()->create();
    $pendaftaran = createPendaftaranForTest($staff, today()->toDateString(), [
        'status' => Pendaftaran::STATUS_DITOLAK,
        'nomor_antrean' => 2,
        'status_token' => str_repeat('b', 64),
        'alasan_penolakan' => '<script>alert("reason")</script>',
    ]);
    $pendaftaran->pasien->update(['nama' => '<script>alert("patient")</script>']);

    $this->get('/antrian-saya/not-a-valid-token')->assertNotFound();

    $this->get(route('pendaftaran.status', $pendaftaran->status_token))
        ->assertOk()
        ->assertSee('002')
        ->assertSee('Pendaftaran ditolak')
        ->assertSee('&lt;script&gt;alert(&quot;patient&quot;)&lt;/script&gt;', false)
        ->assertSee('&lt;script&gt;alert(&quot;reason&quot;)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert("patient")</script>', false)
        ->assertDontSee('<script>alert("reason")</script>', false);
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
    $this->travelTo(now()->startOfDay());

    $petugas = userForRole('petugas');
    $staff = Staff::factory()->create();
    $first = createPendaftaranForTest($staff, today()->toDateString(), [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
    ]);
    $second = createPendaftaranForTest($staff, today()->toDateString(), [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 2,
    ]);

    $this->actingAs($petugas)
        ->patch(route('petugas.antrean.update-status', $first), [
            'status' => Pendaftaran::STATUS_DILAYANI,
        ])
        ->assertInvalid(['status' => 'Status antrean hanya dapat ditandai selesai melalui aksi ini.']);

    $this->post(route('petugas.antrean.call-next', $staff))
        ->assertRedirect(route('petugas.antrean.pasien'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftarans', [
        'id' => $first->id,
        'status' => Pendaftaran::STATUS_DILAYANI,
    ]);
    $this->assertDatabaseHas('pendaftarans', [
        'id' => $second->id,
        'status' => Pendaftaran::STATUS_DISETUJUI,
    ]);

    $this->post(route('petugas.antrean.call-next', $staff))
        ->assertInvalid([
            'queue' => 'Selesaikan pasien yang sedang dilayani sebelum memanggil berikutnya.',
        ]);

    $this->patch(route('petugas.antrean.update-status', $first), [
        'status' => Pendaftaran::STATUS_SELESAI,
    ])->assertSessionHas('success');

    $this->post(route('petugas.antrean.call-next', $staff))
        ->assertSessionHas('success');

    $this->patch(route('petugas.antrean.update-status', $second), [
        'status' => Pendaftaran::STATUS_SELESAI,
    ])->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftarans', [
        'id' => $first->id,
        'status' => Pendaftaran::STATUS_SELESAI,
    ]);
    $this->assertDatabaseHas('pendaftarans', [
        'id' => $second->id,
        'status' => Pendaftaran::STATUS_SELESAI,
    ]);
});

test('doctor can call and finish only appointments assigned to their staff profile', function () {
    $this->travelTo(now()->startOfDay());

    $doctorStaff = Staff::factory()->create();
    $otherStaff = Staff::factory()->create();
    $doctor = userForRole('dokter');
    $doctor->forceFill(['staff_id' => $doctorStaff->id])->save();
    $ownVisit = createPendaftaranForTest($doctorStaff, today()->toDateString(), [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
    ]);
    $otherVisit = createPendaftaranForTest($otherStaff, today()->toDateString(), [
        'status' => Pendaftaran::STATUS_DISETUJUI,
        'nomor_antrean' => 1,
    ]);

    $this->actingAs($doctor)
        ->get(route('dokter.antrean.index'))
        ->assertOk()
        ->assertSee('Antrean pemeriksaan');

    $this->get(route('dokter.antrean.snapshot'))
        ->assertOk()
        ->assertJsonCount(1, 'queues')
        ->assertJsonPath('queues.0.staff_id', $doctorStaff->id);

    $this->post(route('dokter.antrean.call-next'))
        ->assertRedirect(route('dokter.antrean.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftarans', [
        'id' => $ownVisit->id,
        'status' => Pendaftaran::STATUS_DILAYANI,
    ]);

    $this->patch(route('dokter.antrean.update-status', $otherVisit), [
        'status' => Pendaftaran::STATUS_SELESAI,
    ])->assertNotFound();

    $this->patch(route('dokter.antrean.update-status', $ownVisit), [
        'status' => Pendaftaran::STATUS_SELESAI,
    ])->assertSessionHas('success');

    $this->assertDatabaseHas('pendaftarans', [
        'id' => $otherVisit->id,
        'status' => Pendaftaran::STATUS_DISETUJUI,
    ]);

    $pharmacy = userForRole('farmasi');

    $this->actingAs($pharmacy)
        ->post(route('petugas.antrean.call-next', $doctorStaff))
        ->assertForbidden();

    $this->post(route('dokter.antrean.call-next'))
        ->assertForbidden();

    $this->assertDatabaseHas('pendaftarans', [
        'id' => $otherVisit->id,
        'status' => Pendaftaran::STATUS_DISETUJUI,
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
        ->assertSee('Verifikasi pendaftaran')
        ->assertDontSee('Akun aktif');

    $this->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
