<?php

use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pendaftaran;
use App\Models\Resep;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function clinicalUserForTest(string $role, ?Staff $staff = null): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => $role,
        'staff_id' => $staff?->id,
    ])->save();

    return $user;
}

function completedVisitForTest(Staff $staff, string $patientName = 'Pasien Resep'): Pendaftaran
{
    $pasien = Pasien::query()->create([
        'nama' => $patientName,
        'tgl_lahir' => '1990-01-15',
        'jenis_kelamin' => 'P',
        'no_hp' => fake()->unique()->numerify('08##########'),
        'alamat' => 'Jalan Uji Nomor 1',
        'staff_id' => $staff->id,
    ]);

    return $pasien->pendaftarans()->create([
        'staff_id' => $staff->id,
        'tanggal_kunjungan' => today()->toDateString(),
        'jam' => $staff->jam,
        'status' => Pendaftaran::STATUS_SELESAI,
        'nomor_antrean' => 1,
    ]);
}

function createResepForTest(Pendaftaran $pendaftaran, User $dokter, array $items): Resep
{
    $resep = Resep::query()->create([
        'pendaftaran_id' => $pendaftaran->id,
        'dokter_id' => $dokter->id,
        'status' => Resep::STATUS_MENUNGGU,
    ]);

    foreach ($items as $item) {
        $resep->items()->create($item);
    }

    return $resep;
}

test('doctor can add a prescription to an owned completed examination', function () {
    $staff = Staff::factory()->create();
    $doctor = clinicalUserForTest('dokter', $staff);
    $visit = completedVisitForTest($staff);
    $medicine = Obat::query()->create([
        'nama' => 'Paracetamol 500 mg',
        'satuan' => 'tablet',
        'stok' => 20,
        'aktif' => true,
    ]);

    $this->actingAs($doctor)
        ->get(route('dokter.pemeriksaan.index'))
        ->assertOk()
        ->assertSee('Pasien Resep');

    $this->actingAs($doctor)
        ->get(route('dokter.resep.create', $visit))
        ->assertOk()
        ->assertSee('Paracetamol 500 mg');

    $this->post(route('dokter.resep.store', $visit), [
        'items' => [
            [
                'obat_id' => $medicine->id,
                'jumlah' => 6,
                'aturan_pakai' => '1 tablet 3 kali sehari sesudah makan',
            ],
        ],
    ])->assertRedirect(route('dokter.pemeriksaan.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('reseps', [
        'pendaftaran_id' => $visit->id,
        'dokter_id' => $doctor->id,
        'status' => Resep::STATUS_MENUNGGU,
    ]);
    $this->assertDatabaseHas('item_reseps', [
        'obat_id' => $medicine->id,
        'jumlah' => 6,
        'aturan_pakai' => '1 tablet 3 kali sehari sesudah makan',
    ]);
    $this->assertDatabaseHas('obats', ['id' => $medicine->id, 'stok' => 20]);
});

test('doctor examination list only shows patients assigned to their staff profile', function () {
    $doctorStaff = Staff::factory()->create();
    $otherStaff = Staff::factory()->create();
    $doctor = clinicalUserForTest('dokter', $doctorStaff);
    completedVisitForTest($doctorStaff, 'Pasien Dokter Sendiri');
    completedVisitForTest($otherStaff, 'Pasien Dokter Lain');

    $this->actingAs($doctor)
        ->get(route('dokter.pemeriksaan.index'))
        ->assertOk()
        ->assertSee('Pasien Dokter Sendiri')
        ->assertDontSee('Pasien Dokter Lain')
        ->assertSee('pasien yang berkonsultasi dengan Anda');
});

test('doctor cannot prescribe for another doctor or an unfinished examination', function () {
    $doctorStaff = Staff::factory()->create();
    $otherStaff = Staff::factory()->create();
    $doctor = clinicalUserForTest('dokter', $doctorStaff);
    $otherDoctorVisit = completedVisitForTest($otherStaff, 'Pasien Dokter Lain');
    $unfinishedVisit = completedVisitForTest($doctorStaff, 'Pasien Belum Selesai');
    $unfinishedVisit->update(['status' => Pendaftaran::STATUS_DISETUJUI]);

    $this->actingAs($doctor)
        ->get(route('dokter.resep.create', $otherDoctorVisit))
        ->assertNotFound();

    $this->get(route('dokter.resep.create', $unfinishedVisit))
        ->assertNotFound();
});

test('pharmacy advances prescription statuses in order and deducts stock on completion', function () {
    $staff = Staff::factory()->create();
    $doctor = clinicalUserForTest('dokter', $staff);
    $pharmacist = clinicalUserForTest('farmasi');
    $visit = completedVisitForTest($staff);
    $medicine = Obat::query()->create([
        'nama' => 'Amoxicillin 500 mg',
        'satuan' => 'kapsul',
        'stok' => 20,
        'aktif' => true,
    ]);
    $prescription = createResepForTest($visit, $doctor, [
        [
            'obat_id' => $medicine->id,
            'jumlah' => 7,
            'aturan_pakai' => '1 kapsul 3 kali sehari',
        ],
    ]);

    $this->actingAs($pharmacist)
        ->get(route('farmasi.antrean.index'))
        ->assertOk()
        ->assertSee('Pasien Resep')
        ->assertSee('Amoxicillin 500 mg')
        ->assertSee('Menunggu')
        ->assertSee('Mulai racik');

    $this->patch(route('farmasi.resep.update-status', $prescription), [
        'status' => Resep::STATUS_SIAP_DIAMBIL,
    ])->assertInvalid(['status' => 'Status resep harus diperbarui secara berurutan.']);

    $this->assertDatabaseHas('reseps', [
        'id' => $prescription->id,
        'status' => Resep::STATUS_MENUNGGU,
    ]);

    $this->patch(route('farmasi.resep.update-status', $prescription), [
        'status' => Resep::STATUS_DIRACIK,
    ])
        ->assertSessionHas('success');

    $this->get(route('farmasi.antrean.index'))
        ->assertOk()
        ->assertSee('Diracik');

    $this->assertDatabaseHas('obats', ['id' => $medicine->id, 'stok' => 20]);
    $this->assertDatabaseHas('reseps', ['id' => $prescription->id, 'status' => Resep::STATUS_DIRACIK]);

    $this->patch(route('farmasi.resep.update-status', $prescription), [
        'status' => Resep::STATUS_SIAP_DIAMBIL,
    ])->assertSessionHas('success');

    $this->get(route('farmasi.antrean.index'))
        ->assertOk()
        ->assertSee('Siap diambil');

    $this->assertDatabaseHas('obats', ['id' => $medicine->id, 'stok' => 20]);
    $this->assertDatabaseHas('reseps', ['id' => $prescription->id, 'status' => Resep::STATUS_SIAP_DIAMBIL]);

    $this->patch(route('farmasi.resep.update-status', $prescription), [
        'status' => Resep::STATUS_SELESAI,
    ])->assertSessionHas('success');

    $this->get(route('farmasi.antrean.index'))
        ->assertOk()
        ->assertSee('Selesai');

    $this->assertDatabaseHas('obats', ['id' => $medicine->id, 'stok' => 13]);
    $this->assertDatabaseHas('reseps', [
        'id' => $prescription->id,
        'status' => Resep::STATUS_SELESAI,
        'diserahkan_oleh' => $pharmacist->id,
    ]);

    $this->patch(route('farmasi.resep.update-status', $prescription), [
        'status' => Resep::STATUS_SELESAI,
    ])->assertInvalid(['status' => 'Status resep harus diperbarui secara berurutan.']);

    $this->assertDatabaseHas('obats', ['id' => $medicine->id, 'stok' => 13]);
});

test('pharmacy refuses a prescription with insufficient stock without partial deductions', function () {
    $staff = Staff::factory()->create();
    $doctor = clinicalUserForTest('dokter', $staff);
    $pharmacist = clinicalUserForTest('farmasi');
    $visit = completedVisitForTest($staff);
    $availableMedicine = Obat::query()->create([
        'nama' => 'Vitamin C 500 mg',
        'satuan' => 'tablet',
        'stok' => 10,
        'aktif' => true,
    ]);
    $shortageMedicine = Obat::query()->create([
        'nama' => 'Zinc 20 mg',
        'satuan' => 'tablet',
        'stok' => 1,
        'aktif' => true,
    ]);
    $prescription = createResepForTest($visit, $doctor, [
        [
            'obat_id' => $availableMedicine->id,
            'jumlah' => 4,
            'aturan_pakai' => '1 kali sehari',
        ],
        [
            'obat_id' => $shortageMedicine->id,
            'jumlah' => 3,
            'aturan_pakai' => '1 kali sehari',
        ],
    ]);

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
    ])
        ->assertInvalid(["obat_{$shortageMedicine->id}" => 'Stok Zinc 20 mg tidak cukup']);

    $this->assertDatabaseHas('obats', ['id' => $availableMedicine->id, 'stok' => 10]);
    $this->assertDatabaseHas('obats', ['id' => $shortageMedicine->id, 'stok' => 1]);
    $this->assertDatabaseHas('reseps', [
        'id' => $prescription->id,
        'status' => Resep::STATUS_SIAP_DIAMBIL,
    ]);
});

test('pharmacy can add medicine and receive stock with role protection', function () {
    $pharmacist = clinicalUserForTest('farmasi');
    $doctor = clinicalUserForTest('dokter', Staff::factory()->create());

    $this->get(route('farmasi.antrean.index'))->assertRedirect(route('login'));

    $this->actingAs($doctor)
        ->post(route('farmasi.obat.store'), [
            'nama' => 'Obat Tidak Diizinkan',
            'satuan' => 'tablet',
            'stok' => 10,
        ])
        ->assertForbidden();

    $this->actingAs($pharmacist)
        ->post(route('farmasi.obat.store'), [
            'nama' => 'Ibuprofen 200 mg',
            'satuan' => 'tablet',
            'stok' => 4,
        ])
        ->assertSessionHas('success');

    $medicine = Obat::query()->where('nama', 'Ibuprofen 200 mg')->firstOrFail();

    $this->post(route('farmasi.obat.add-stock', $medicine), ['jumlah' => 8])
        ->assertSessionHas('success');

    $this->assertDatabaseHas('obats', [
        'id' => $medicine->id,
        'stok' => 12,
    ]);
});

test('doctor and pharmacy accounts are redirected to their own workspaces after login', function () {
    $doctorStaff = Staff::factory()->create();
    $doctor = User::factory()->create([
        'name' => 'Dokter Akun Uji',
        'email' => 'dokter-akun@example.test',
    ]);
    $doctor->forceFill([
        'role' => 'dokter',
        'staff_id' => $doctorStaff->id,
    ])->save();
    $pharmacist = User::factory()->create([
        'name' => 'Farmasi Akun Uji',
        'email' => 'farmasi-akun@example.test',
    ]);
    $pharmacist->forceFill(['role' => 'farmasi'])->save();

    $this->post(route('login'), [
        'email' => $doctor->email,
        'password' => 'password',
    ])->assertRedirect(route('dokter.pemeriksaan.index'));

    $this->get(route('dokter.pemeriksaan.index'))
        ->assertOk()
        ->assertSee('Resep pemeriksaan')
        ->assertDontSee('Akun aktif');

    $this->post(route('logout'));

    $this->post(route('login'), [
        'email' => $pharmacist->email,
        'password' => 'password',
    ])->assertRedirect(route('farmasi.antrean.index'));

    $this->get(route('farmasi.antrean.index'))
        ->assertOk()
        ->assertSee('Antrean obat dan stok')
        ->assertDontSee('Akun aktif');
});
