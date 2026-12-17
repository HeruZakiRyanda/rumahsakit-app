<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePendaftaranRequest;
use App\Models\Pasien;
use App\Models\Pendaftaran;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PendaftaranController extends Controller
{
    public function create(): View
    {
        $staffs = Staff::query()
            ->where('posisi', 'Dokter')
            ->orderBy('nama')
            ->get(['id', 'nama', 'hari', 'jam']);

        return view('pendaftaran.daftar', ['staffs' => $staffs]);
    }

    public function store(StorePendaftaranRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $staff = Staff::query()
            ->whereKey($validated['staff_id'])
            ->where('posisi', 'Dokter')
            ->firstOrFail();

        $dayNames = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
        $visitDay = $dayNames[Carbon::parse($validated['tanggal_kunjungan'])->isoWeekday()];

        if (mb_strtolower(trim($staff->hari)) !== mb_strtolower($visitDay)) {
            throw ValidationException::withMessages([
                'tanggal_kunjungan' => "Dokter tersebut hanya praktik pada hari {$staff->hari}.",
            ]);
        }

        $pendaftaran = DB::transaction(function () use ($validated, $staff): Pendaftaran {
            $pasien = Pasien::query()
                ->where('no_identitas', $validated['no_identitas'])
                ->lockForUpdate()
                ->first();

            if ($pasien === null) {
                $pasien = Pasien::query()
                    ->whereNull('no_identitas')
                    ->where('nama', $validated['nama'])
                    ->whereDate('tgl_lahir', $validated['tgl_lahir'])
                    ->where('no_hp', $validated['no_hp'])
                    ->lockForUpdate()
                    ->first();
            }

            if ($pasien === null) {
                $pasien = Pasien::query()->firstOrCreate(
                    ['no_identitas' => $validated['no_identitas']],
                    [
                        'nama' => $validated['nama'],
                        'tgl_lahir' => $validated['tgl_lahir'],
                        'jenis_kelamin' => $validated['jenis_kelamin'],
                        'no_hp' => $validated['no_hp'],
                        'alamat' => $validated['alamat'],
                        'staff_id' => $staff->id,
                    ],
                );
            } elseif ($pasien->no_identitas === null) {
                $pasien->update(['no_identitas' => $validated['no_identitas']]);
            }

            $pasien = Pasien::query()->whereKey($pasien->id)->lockForUpdate()->firstOrFail();

            $alreadyRegistered = $pasien->pendaftarans()
                ->where('staff_id', $staff->id)
                ->whereDate('tanggal_kunjungan', $validated['tanggal_kunjungan'])
                ->where('status', '!=', Pendaftaran::STATUS_DITOLAK)
                ->exists();

            if ($alreadyRegistered) {
                throw ValidationException::withMessages([
                    'tanggal_kunjungan' => 'Pendaftaran untuk pasien dan dokter ini pada tanggal tersebut sudah ada.',
                ]);
            }

            Staff::query()
                ->whereKey($staff->id)
                ->lockForUpdate()
                ->firstOrFail();

            $nomorTerakhir = Pendaftaran::query()
                ->where('staff_id', $staff->id)
                ->whereDate('tanggal_kunjungan', $validated['tanggal_kunjungan'])
                ->whereNotNull('nomor_antrean')
                ->max('nomor_antrean');

            return $pasien->pendaftarans()->create([
                'staff_id' => $staff->id,
                'tanggal_kunjungan' => $validated['tanggal_kunjungan'],
                'jam' => $staff->jam,
                'status' => Pendaftaran::STATUS_MENUNGGU_VERIFIKASI,
                'nomor_antrean' => (int) $nomorTerakhir + 1,
                'status_token' => Str::random(64),
            ]);
        });

        return redirect()->route('pendaftaran.status', $pendaftaran->status_token)
            ->with('success', 'Pendaftaran terkirim. Nomor antrean Anda sudah ditentukan dan menunggu verifikasi petugas.');
    }

    public function status(string $statusToken): View
    {
        $pendaftaran = Pendaftaran::query()
            ->with(['pasien', 'staff'])
            ->where('status_token', $statusToken)
            ->firstOrFail();

        session(['pendaftaran_status_token' => $statusToken]);

        return view('pendaftaran.status', [
            'pendaftaran' => $pendaftaran,
            'snapshotUrl' => route('pendaftaran.snapshot', $statusToken),
        ]);
    }

    public function statusSnapshot(string $statusToken): JsonResponse
    {
        $pendaftaran = Pendaftaran::query()
            ->with('staff:id,nama')
            ->where('status_token', $statusToken)
            ->firstOrFail();

        $appointments = Pendaftaran::query()
            ->inCallQueue($pendaftaran->tanggal_kunjungan->toDateString())
            ->where('staff_id', $pendaftaran->staff_id)
            ->orderBy('nomor_antrean')
            ->get(['nomor_antrean', 'status']);
        $summary = Pendaftaran::summarizeDoctorQueue($appointments);

        return response()->json([
            'queues' => [[
                'doctor_name' => $pendaftaran->staff->nama,
                'patient_number' => $pendaftaran->nomor_antrean,
                'patient_status' => $pendaftaran->status,
                'patient_status_label' => $pendaftaran->status_label,
                'rejection_reason' => $pendaftaran->status === Pendaftaran::STATUS_DITOLAK
                    ? $pendaftaran->alasan_penolakan
                    : null,
                'current_number' => $summary['current_number'],
                'current_numbers' => $summary['current_numbers'],
                'next_numbers' => $summary['next_numbers'],
            ]],
        ])->header('Cache-Control', 'private, no-store');
    }
}
