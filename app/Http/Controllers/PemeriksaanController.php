<?php

namespace App\Http\Controllers;

use App\Http\Requests\Dokter\StorePemeriksaanRequest;
use App\Models\Pendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PemeriksaanController extends Controller
{
    public function edit(Pendaftaran $pendaftaran): View
    {
        Gate::authorize('recordExamination', $pendaftaran);

        $pendaftaran->load(['pasien', 'pemeriksaan']);

        return view('dokter.pemeriksaan.form', ['pendaftaran' => $pendaftaran]);
    }

    public function store(
        StorePemeriksaanRequest $request,
        Pendaftaran $pendaftaran,
    ): RedirectResponse {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $pendaftaran): void {
            $lockedPendaftaran = Pendaftaran::query()
                ->whereKey($pendaftaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('recordExamination', $lockedPendaftaran);

            $lockedPendaftaran->pemeriksaan()->updateOrCreate([], $validated);
        });

        return redirect()
            ->route('dokter.pasien.show', $pendaftaran->pasien_id)
            ->with('success', 'Catatan pemeriksaan berhasil disimpan.');
    }
}
