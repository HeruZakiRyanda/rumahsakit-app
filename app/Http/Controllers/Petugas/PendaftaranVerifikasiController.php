<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PendaftaranVerifikasiController extends Controller
{
    public function index(): View
    {
        $pendaftarans = Pendaftaran::query()
            ->with(['pasien', 'staff'])
            ->where('status', Pendaftaran::STATUS_MENUNGGU_VERIFIKASI)
            ->orderBy('tanggal_kunjungan')
            ->orderBy('jam')
            ->paginate(15);

        return view('petugas.pendaftaran.index', ['pendaftarans' => $pendaftarans]);
    }

    public function approve(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $nomorAntrean = DB::transaction(function () use ($request, $pendaftaran): int {
            $pendaftaran = Pendaftaran::query()
                ->whereKey($pendaftaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pendaftaran->status !== Pendaftaran::STATUS_MENUNGGU_VERIFIKASI) {
                throw ValidationException::withMessages([
                    'pendaftaran' => 'Pendaftaran ini sudah diverifikasi.',
                ]);
            }

            Staff::query()
                ->whereKey($pendaftaran->staff_id)
                ->lockForUpdate()
                ->firstOrFail();

            $nomorAntrean = $pendaftaran->nomor_antrean;

            if ($nomorAntrean === null) {
                $nomorTerakhir = Pendaftaran::query()
                    ->where('staff_id', $pendaftaran->staff_id)
                    ->whereDate('tanggal_kunjungan', $pendaftaran->tanggal_kunjungan->toDateString())
                    ->whereNotNull('nomor_antrean')
                    ->max('nomor_antrean');

                $nomorAntrean = (int) $nomorTerakhir + 1;
            }

            $nomorAntrean = (int) $nomorAntrean;

            $pendaftaran->update([
                'status' => Pendaftaran::STATUS_DISETUJUI,
                'nomor_antrean' => $nomorAntrean,
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_pada' => now(),
                'alasan_penolakan' => null,
            ]);

            return $nomorAntrean;
        });

        return back()->with('success', "Pendaftaran disetujui. Nomor antrean: {$nomorAntrean}.");
    }

    public function reject(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $pendaftaran, $validated): void {
            $pendaftaran = Pendaftaran::query()
                ->whereKey($pendaftaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pendaftaran->status !== Pendaftaran::STATUS_MENUNGGU_VERIFIKASI) {
                throw ValidationException::withMessages([
                    'pendaftaran' => 'Pendaftaran ini sudah diverifikasi.',
                ]);
            }

            $pendaftaran->update([
                'status' => Pendaftaran::STATUS_DITOLAK,
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_pada' => now(),
                'alasan_penolakan' => $validated['alasan_penolakan'],
            ]);
        });

        return back()->with('success', 'Pendaftaran ditolak.');
    }
}
