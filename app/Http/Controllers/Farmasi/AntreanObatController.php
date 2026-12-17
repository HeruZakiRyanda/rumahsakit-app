<?php

namespace App\Http\Controllers\Farmasi;

use App\Http\Controllers\Controller;
use App\Models\Obat;
use App\Models\Resep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AntreanObatController extends Controller
{
    public function index(): View
    {
        $resep = Resep::query()
            ->with(['pendaftaran.pasien', 'pendaftaran.staff', 'dokter', 'items.obat'])
            ->where('status', Resep::STATUS_MENUNGGU)
            ->orderBy('created_at')
            ->paginate(15);

        $resepDiserahkan = Resep::query()
            ->with(['pendaftaran.pasien', 'pendaftaran.staff', 'items.obat'])
            ->where('status', Resep::STATUS_DISERAHKAN)
            ->orderByDesc('diserahkan_pada')
            ->paginate(10, ['*'], 'diserahkan_page');

        $obats = Obat::query()->orderBy('nama')->paginate(15, ['*'], 'obat_page');

        return view('farmasi.antrean.index', compact('resep', 'resepDiserahkan', 'obats'));
    }

    public function storeMedicine(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', 'unique:obats,nama'],
            'satuan' => ['required', 'string', 'max:40'],
            'stok' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        Obat::query()->create($validated + ['aktif' => true]);

        return back()->with('success', 'Obat berhasil ditambahkan ke katalog.');
    }

    public function addStock(Request $request, Obat $obat): RedirectResponse
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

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

    public function dispense(Request $request, Resep $resep): RedirectResponse
    {
        DB::transaction(function () use ($request, $resep): void {
            $resep = Resep::query()
                ->whereKey($resep->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($resep->status !== Resep::STATUS_MENUNGGU) {
                throw ValidationException::withMessages([
                    'resep' => 'Resep ini sudah diserahkan sebelumnya.',
                ]);
            }

            $items = $resep->items()->orderBy('obat_id')->get();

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
                'status' => Resep::STATUS_DISERAHKAN,
                'diserahkan_oleh' => $request->user()->id,
                'diserahkan_pada' => now(),
            ]);
        });

        return back()->with('success', 'Obat berhasil diserahkan dan stok telah diperbarui.');
    }
}
