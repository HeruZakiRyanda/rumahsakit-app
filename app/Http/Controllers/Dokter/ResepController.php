<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\Obat;
use App\Models\Pendaftaran;
use App\Models\Resep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

    public function create(Request $request, Pendaftaran $pendaftaran): View
    {
        abort_if($request->user()->staff_id === null, 403);

        $this->ensureCanPrescribe($request, $pendaftaran);

        $obats = Obat::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'nama', 'satuan']);

        return view('dokter.resep.create', compact('pendaftaran', 'obats'));
    }

    public function store(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        abort_if($request->user()->staff_id === null, 403);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.obat_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('obats', 'id')->where('aktif', true),
            ],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.aturan_pakai' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $pendaftaran, $validated): void {
            $lockedPendaftaran = Pendaftaran::query()
                ->whereKey($pendaftaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureCanPrescribe($request, $lockedPendaftaran);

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

    private function ensureCanPrescribe(Request $request, Pendaftaran $pendaftaran): void
    {
        abort_unless(
            (int) $pendaftaran->staff_id === (int) $request->user()->staff_id
            && $pendaftaran->status === Pendaftaran::STATUS_SELESAI,
            404,
        );

        abort_if($pendaftaran->resep()->exists(), 404);
    }
}
