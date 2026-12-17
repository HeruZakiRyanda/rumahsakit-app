<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dokter\StoreResepRequest;
use App\Models\Obat;
use App\Models\Pendaftaran;
use App\Models\Resep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResepController extends Controller
{
    public function index(Request $request): View
    {
        $staffId = $request->user()->staff_id;
        abort_if($staffId === null, 403);

        $pendaftarans = Pendaftaran::query()
            ->with(['pasien', 'resep'])
            ->where('staff_id', $staffId)
            ->where('status', Pendaftaran::STATUS_SELESAI)
            ->whereDoesntHave('resep')
            ->orderByDesc('tanggal_kunjungan')
            ->paginate(15);

        return view('dokter.pemeriksaan.index', ['pendaftarans' => $pendaftarans]);
    }

    public function create(Pendaftaran $pendaftaran): View
    {
        Gate::authorize('createPrescription', $pendaftaran);

        $obats = Obat::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'nama', 'satuan']);

        return view('dokter.resep.create', compact('pendaftaran', 'obats'));
    }

    public function store(StoreResepRequest $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $pendaftaran, $validated): void {
            $lockedPendaftaran = Pendaftaran::query()
                ->whereKey($pendaftaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('createPrescription', $lockedPendaftaran);

            foreach ($validated['items'] as $item) {
                $obatExists = Obat::query()
                    ->whereKey($item['obat_id'])
                    ->where('aktif', true)
                    ->exists();

                if (! $obatExists) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu obat yang dipilih sudah tidak tersedia.',
                    ]);
                }
            }

            $resep = Resep::query()->create([
                'pendaftaran_id' => $lockedPendaftaran->id,
                'dokter_id' => $request->user()->id,
                'status' => Resep::STATUS_MENUNGGU,
            ]);

            foreach ($validated['items'] as $item) {
                $resep->items()->create($item);
            }
        });

        return redirect()->route('dokter.pemeriksaan.index')
            ->with('success', 'Resep tersimpan dan sudah masuk antrean obat.');
    }
}
