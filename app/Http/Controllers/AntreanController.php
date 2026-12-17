<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AntreanController extends Controller
{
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

        $jumlahMenunggu = Pendaftaran::query()
            ->whereDate('tanggal_kunjungan', $tanggalHariIni)
            ->where('status', Pendaftaran::STATUS_DISETUJUI)
            ->count();

        $jumlahDilayani = Pendaftaran::query()
            ->whereDate('tanggal_kunjungan', $tanggalHariIni)
            ->where('status', Pendaftaran::STATUS_DILAYANI)
            ->count();

        $jumlahSelesai = Pendaftaran::query()
            ->whereDate('tanggal_kunjungan', $tanggalHariIni)
            ->where('status', Pendaftaran::STATUS_SELESAI)
            ->count();

        return view('antrean.pasien', compact(
            'pendaftarans',
            'jumlahMenunggu',
            'jumlahDilayani',
            'jumlahSelesai',
        ));
    }

    public function updateStatus(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Pendaftaran::STATUS_DILAYANI,
                Pendaftaran::STATUS_SELESAI,
            ])],
        ]);

        DB::transaction(function () use ($pendaftaran, $validated): void {
            $pendaftaran = Pendaftaran::query()
                ->whereKey($pendaftaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            $validTransition = (
                $pendaftaran->status === Pendaftaran::STATUS_DISETUJUI
                && $validated['status'] === Pendaftaran::STATUS_DILAYANI
            ) || (
                $pendaftaran->status === Pendaftaran::STATUS_DILAYANI
                && $validated['status'] === Pendaftaran::STATUS_SELESAI
            );

            if (! $validTransition) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status antrean tidak valid.',
                ]);
            }

            $pendaftaran->update(['status' => $validated['status']]);
        });

        return back()->with('success', 'Status antrean diperbarui.');
    }
}
