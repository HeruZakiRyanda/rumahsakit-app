<?php

namespace App\Http\Controllers;

use App\Models\Pasien;
use App\Models\Pendaftaran;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tgl_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'no_hp' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:255'],
            'staff_id' => [
                'required',
                Rule::exists('staffs', 'id')->where('posisi', 'Dokter'),
            ],
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'tgl_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'tanggal_kunjungan.after_or_equal' => 'Tanggal kunjungan tidak boleh sebelum hari ini.',
        ]);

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
            $pasien = Pasien::query()->firstOrCreate(
                [
                    'nama' => $validated['nama'],
                    'tgl_lahir' => $validated['tgl_lahir'],
                    'no_hp' => $validated['no_hp'],
                ],
                [
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'alamat' => $validated['alamat'],
                    'staff_id' => $staff->id,
                ],
            );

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

        $antreanDokter = Pendaftaran::query()
            ->where('staff_id', $pendaftaran->staff_id)
            ->whereDate('tanggal_kunjungan', $pendaftaran->tanggal_kunjungan->toDateString())
            ->whereIn('status', [
                Pendaftaran::STATUS_DISETUJUI,
                Pendaftaran::STATUS_DILAYANI,
                Pendaftaran::STATUS_SELESAI,
            ])
            ->orderBy('nomor_antrean')
            ->paginate(20);

        session(['pendaftaran_status_token' => $statusToken]);

        return view('pendaftaran.status', [
            'pendaftaran' => $pendaftaran,
            'antreanDokter' => $antreanDokter,
        ]);
    }
}
