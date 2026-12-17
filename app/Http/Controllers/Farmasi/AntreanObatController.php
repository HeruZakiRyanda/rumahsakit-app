<?php

namespace App\Http\Controllers\Farmasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farmasi\AddStockRequest;
use App\Http\Requests\Farmasi\StoreObatRequest;
use App\Http\Requests\Farmasi\UpdateResepStatusRequest;
use App\Models\Obat;
use App\Models\Resep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AntreanObatController extends Controller
{
    public function index(): View
    {
        $resepAktif = Resep::query()
            ->with(['pendaftaran.pasien', 'pendaftaran.staff', 'dokter', 'items.obat'])
            ->whereIn('status', Resep::STATUS_AKTIF)
            ->orderBy('created_at')
            ->paginate(15);

        $resepSelesai = Resep::query()
            ->with(['pendaftaran.pasien', 'pendaftaran.staff', 'items.obat'])
            ->where('status', Resep::STATUS_SELESAI)
            ->orderByDesc('diserahkan_pada')
            ->paginate(10, ['*'], 'diserahkan_page');

        $obats = Obat::query()->orderBy('nama')->paginate(15, ['*'], 'obat_page');

        return view('farmasi.antrean.index', compact('resepAktif', 'resepSelesai', 'obats'));
    }

    public function storeMedicine(StoreObatRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Obat::query()->create($validated + ['aktif' => true]);

        return back()->with('success', 'Obat berhasil ditambahkan ke katalog.');
    }

    public function addStock(AddStockRequest $request, Obat $obat): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($obat, $validated): void {
            $obat = Obat::query()->whereKey($obat->id)->lockForUpdate()->firstOrFail();
            $stokBaru = $obat->stok + $validated['jumlah'];

            if ($stokBaru > 1000000) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok setelah penambahan tidak boleh melebihi 1.000.000.',
                ]);
            }

            $obat->update(['stok' => $stokBaru]);
        });

        return back()->with('success', 'Stok obat berhasil ditambahkan.');
    }

    public function updateStatus(UpdateResepStatusRequest $request, Resep $resep): RedirectResponse
    {
        $nextStatus = $request->validated()['status'];

        DB::transaction(function () use ($request, $resep, $nextStatus): void {
            $resep = Resep::query()
                ->whereKey($resep->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($resep->nextStatus() !== $nextStatus) {
                throw ValidationException::withMessages([
                    'status' => 'Status resep harus diperbarui secara berurutan.',
                ]);
            }

            if ($nextStatus !== Resep::STATUS_SELESAI) {
                $resep->update(['status' => $nextStatus]);

                return;
            }

            $items = $resep->items()->orderBy('obat_id')->lockForUpdate()->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'resep' => 'Resep tidak memiliki item obat.',
                ]);
            }

            $obatsTerkunci = collect();
            $errors = [];

            foreach ($items as $item) {
                $obat = Obat::query()->whereKey($item->obat_id)->lockForUpdate()->firstOrFail();
                $obatsTerkunci->put($obat->id, $obat);

                if (! $obat->aktif) {
                    $errors["obat_{$obat->id}"] = "Obat {$obat->nama} sudah tidak aktif.";
                } elseif ($obat->stok < $item->jumlah) {
                    $errors["obat_{$obat->id}"] = "Stok {$obat->nama} tidak cukup. Stok tersedia: {$obat->stok}.";
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            foreach ($items as $item) {
                $obatsTerkunci->get($item->obat_id)->decrement('stok', $item->jumlah);
            }

            $resep->update([
                'status' => Resep::STATUS_SELESAI,
                'diserahkan_oleh' => $request->user()->id,
                'diserahkan_pada' => now(),
            ]);
        });

        $message = match ($nextStatus) {
            Resep::STATUS_DIRACIK => 'Resep mulai diracik.',
            Resep::STATUS_SIAP_DIAMBIL => 'Resep siap diambil.',
            Resep::STATUS_SELESAI => 'Resep selesai diserahkan dan stok telah diperbarui.',
        };

        return back()->with('success', $message);
    }
}
