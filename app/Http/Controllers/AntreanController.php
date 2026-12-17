<?php

namespace App\Http\Controllers;

use App\Http\Requests\CallNextPatientRequest;
use App\Http\Requests\UpdateAntreanStatusRequest;
use App\Models\Pendaftaran;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AntreanController extends Controller
{
    public function display(): View
    {
        return view('antrean.layar', [
            'snapshotUrl' => route('antrean.display.snapshot'),
        ]);
    }

    public function displaySnapshot(): JsonResponse
    {
        $staffs = Staff::query()
            ->where('posisi', 'Dokter')
            ->orderBy('nama')
            ->get(['id', 'nama']);

        return response()->json([
            'queues' => $this->buildQueueSnapshot($staffs),
        ])->header('Cache-Control', 'no-store');
    }

    public function index(): View
    {
        $tanggalHariIni = today()->toDateString();

        $pendaftarans = Pendaftaran::query()
            ->with(['pasien', 'staff'])
            ->whereDate('tanggal_kunjungan', $tanggalHariIni)
            ->whereIn('status', [
                Pendaftaran::STATUS_DISETUJUI,
                Pendaftaran::STATUS_DILAYANI,
                Pendaftaran::STATUS_SELESAI,
            ])
            ->orderBy('staff_id')
            ->orderBy('nomor_antrean')
            ->paginate(20);

        $summary = $this->buildSummaryCounts($tanggalHariIni);

        return view('antrean.pasien', [
            'pendaftarans' => $pendaftarans,
            'jumlahMenunggu' => $summary['waiting'],
            'jumlahDilayani' => $summary['serving'],
            'jumlahSelesai' => $summary['completed'],
            'snapshotUrl' => route('petugas.antrean.snapshot'),
        ]);
    }

    public function doctorIndex(Request $request): View
    {
        $staffId = $request->user()->staff_id;
        abort_if($staffId === null, 403);

        Staff::query()
            ->whereKey($staffId)
            ->where('posisi', 'Dokter')
            ->firstOrFail();

        return view('antrean.dokter', [
            'snapshotUrl' => route('dokter.antrean.snapshot'),
        ]);
    }

    public function snapshot(Request $request): JsonResponse
    {
        $user = $request->user();
        $staffs = $this->doctorStaffsForUser($user);

        return response()->json($this->buildSnapshotPayload($user, $staffs))
            ->header('Cache-Control', 'private, no-store');
    }

    public function callNextForStaff(CallNextPatientRequest $request, Staff $staff): RedirectResponse|JsonResponse
    {
        $queueNumber = $this->callNext($staff);
        $message = 'Nomor antrean '.str_pad((string) $queueNumber, 3, '0', STR_PAD_LEFT).' dipanggil.';

        if ($request->expectsJson()) {
            return $this->snapshotActionResponse($request->user(), $message, [
                'queue_number' => $queueNumber,
            ]);
        }

        return redirect()->route('petugas.antrean.pasien')
            ->with('success', $message);
    }

    public function callNextForDoctor(CallNextPatientRequest $request): RedirectResponse|JsonResponse
    {
        $staff = Staff::query()
            ->whereKey($request->user()->staff_id)
            ->where('posisi', 'Dokter')
            ->firstOrFail();
        $queueNumber = $this->callNext($staff);
        $message = 'Nomor antrean '.str_pad((string) $queueNumber, 3, '0', STR_PAD_LEFT).' dipanggil.';

        if ($request->expectsJson()) {
            return $this->snapshotActionResponse($request->user(), $message, [
                'queue_number' => $queueNumber,
            ]);
        }

        return redirect()->route('dokter.antrean.index')
            ->with('success', $message);
    }

    public function updateStatus(UpdateAntreanStatusRequest $request, Pendaftaran $pendaftaran): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($pendaftaran, $validated): void {
            $pendaftaran = Pendaftaran::query()
                ->whereKey($pendaftaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('completeExamination', $pendaftaran);

            if (
                $pendaftaran->status !== Pendaftaran::STATUS_DILAYANI
                || $validated['status'] !== Pendaftaran::STATUS_SELESAI
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status antrean tidak valid.',
                ]);
            }

            $pendaftaran->update(['status' => $validated['status']]);
        });

        $message = 'Pemeriksaan ditandai selesai.';

        if ($request->expectsJson()) {
            return $this->snapshotActionResponse($request->user(), $message);
        }

        return back()->with('success', $message);
    }

    /**
     * @return Collection<int, Staff>
     */
    private function doctorStaffsForUser(User $user): Collection
    {
        $staffs = Staff::query()
            ->where('posisi', 'Dokter')
            ->when(
                $user->role === 'dokter',
                fn ($query) => $query->whereKey($user->staff_id),
            )
            ->orderBy('nama')
            ->get(['id', 'nama']);

        if ($user->role === 'dokter' && $staffs->isEmpty()) {
            abort(403);
        }

        return $staffs;
    }

    /**
     * @param  Collection<int, Staff>  $staffs
     * @return array{
     *     queues: list<array<string, mixed>>,
     *     summary?: array{waiting: int, serving: int, completed: int}
     * }
     */
    private function buildSnapshotPayload(User $user, Collection $staffs): array
    {
        $payload = [
            'queues' => $this->buildQueueSnapshot($staffs, $user),
        ];

        if ($user->role === 'petugas') {
            $payload['summary'] = $this->buildSummaryCounts(today()->toDateString());
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function snapshotActionResponse(User $user, string $message, array $extra = []): JsonResponse
    {
        $staffs = $this->doctorStaffsForUser($user);

        return response()->json(array_merge(
            ['message' => $message],
            $extra,
            $this->buildSnapshotPayload($user, $staffs),
        ))->header('Cache-Control', 'private, no-store');
    }

    /**
     * @return array{waiting: int, serving: int, completed: int}
     */
    private function buildSummaryCounts(string $date): array
    {
        $counts = Pendaftaran::query()
            ->whereDate('tanggal_kunjungan', $date)
            ->whereIn('status', [
                Pendaftaran::STATUS_DISETUJUI,
                Pendaftaran::STATUS_DILAYANI,
                Pendaftaran::STATUS_SELESAI,
            ])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'waiting' => (int) ($counts[Pendaftaran::STATUS_DISETUJUI] ?? 0),
            'serving' => (int) ($counts[Pendaftaran::STATUS_DILAYANI] ?? 0),
            'completed' => (int) ($counts[Pendaftaran::STATUS_SELESAI] ?? 0),
        ];
    }

    /**
     * @return list<array{
     *     staff_id: int,
     *     doctor_name: string,
     *     current_number: int|null,
     *     current_numbers: list<int>,
     *     next_numbers: list<int>,
     *     call_next_url?: string,
     *     call_next_enabled?: bool,
     *     finish_url?: string|null,
     *     examination_url?: string|null
     * }>
     */
    private function buildQueueSnapshot(Collection $staffs, ?User $user = null): array
    {
        $staffIds = $staffs->modelKeys();
        $appointmentsByStaff = Pendaftaran::query()
            ->inCallQueue(today()->toDateString())
            ->whereIn('staff_id', $staffIds)
            ->orderBy('staff_id')
            ->orderBy('nomor_antrean')
            ->get(['id', 'staff_id', 'nomor_antrean', 'status'])
            ->groupBy('staff_id');

        return $staffs->map(function (Staff $staff) use ($appointmentsByStaff, $user): array {
            $appointments = $appointmentsByStaff->get($staff->id, collect());
            $summary = Pendaftaran::summarizeDoctorQueue($appointments);
            $item = [
                'staff_id' => $staff->id,
                'doctor_name' => $staff->nama,
                'current_number' => $summary['current_number'],
                'current_numbers' => $summary['current_numbers'],
                'next_numbers' => $summary['next_numbers'],
            ];

            if ($user === null) {
                return $item;
            }

            $isPetugas = $user->role === 'petugas';
            $current = $summary['current'];

            return array_merge($item, [
                'call_next_url' => $isPetugas
                    ? route('petugas.antrean.call-next', $staff)
                    : route('dokter.antrean.call-next'),
                'call_next_enabled' => ! $summary['has_current'] && $summary['has_waiting'],
                'finish_url' => $current === null
                    ? null
                    : route(
                        $isPetugas ? 'petugas.antrean.update-status' : 'dokter.antrean.update-status',
                        $current,
                    ),
                'examination_url' => (! $isPetugas && $current !== null)
                    ? route('dokter.pemeriksaan.edit', $current)
                    : null,
            ]);
        })->all();
    }

    private function callNext(Staff $staff): int
    {
        return DB::transaction(function () use ($staff): int {
            Staff::query()
                ->whereKey($staff->id)
                ->where('posisi', 'Dokter')
                ->lockForUpdate()
                ->firstOrFail();

            $appointments = Pendaftaran::query()
                ->where('staff_id', $staff->id)
                ->whereDate('tanggal_kunjungan', today()->toDateString());

            if ((clone $appointments)->where('status', Pendaftaran::STATUS_DILAYANI)->exists()) {
                throw ValidationException::withMessages([
                    'queue' => 'Selesaikan pasien yang sedang dilayani sebelum memanggil berikutnya.',
                ]);
            }

            $next = (clone $appointments)
                ->where('status', Pendaftaran::STATUS_DISETUJUI)
                ->orderBy('nomor_antrean')
                ->lockForUpdate()
                ->first();

            if ($next === null) {
                throw ValidationException::withMessages([
                    'queue' => 'Tidak ada pasien menunggu untuk dipanggil.',
                ]);
            }

            $next->update(['status' => Pendaftaran::STATUS_DILAYANI]);

            return (int) $next->nomor_antrean;
        });
    }
}
