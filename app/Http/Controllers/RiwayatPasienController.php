<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchPasienRequest;
use App\Models\Pasien;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RiwayatPasienController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Pasien::class);

        $user = $request->user();
        $searchTerm = trim((string) $request->session()->get($this->searchSessionKey($user)));
        $pasiensQuery = Pasien::query();

        if ($user->role === 'dokter') {
            $pasiensQuery->whereHas('pendaftarans', function (Builder $query) use ($user): void {
                $query->where('staff_id', $user->staff_id);
            });
        }

        $pasiensQuery->withCount([
            'pendaftarans' => function (Builder $query) use ($user): void {
                if ($user->role === 'dokter') {
                    $query->where('staff_id', $user->staff_id);
                }
            },
        ]);

        if ($searchTerm === '') {
            $pasiensQuery->whereKey(-1);
        } else {
            $searchTerm = strtr($searchTerm, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $pasiensQuery->where(function (Builder $query) use ($searchTerm): void {
                $pattern = $searchTerm.'%';

                $query->whereRaw("nama LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("no_identitas LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $pasiens = $pasiensQuery
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate(15);

        return view('pasien.riwayat.index', [
            'pasiens' => $pasiens,
            'searchTerm' => $request->session()->get($this->searchSessionKey($user), ''),
        ]);
    }

    public function search(SearchPasienRequest $request): RedirectResponse
    {
        $user = $request->user();
        $searchTerm = trim((string) ($request->validated()['q'] ?? ''));
        $sessionKey = $this->searchSessionKey($user);

        if ($searchTerm === '') {
            $request->session()->forget($sessionKey);
        } else {
            $request->session()->put($sessionKey, $searchTerm);
        }

        return redirect()->route($this->indexRoute($user));
    }

    public function show(Request $request, Pasien $pasien): View
    {
        Gate::authorize('view', $pasien);

        $visitsQuery = $pasien->pendaftarans()
            ->with([
                'staff:id,nama',
                'pemeriksaan:id,pendaftaran_id,keluhan,diagnosis',
                'resep:id,pendaftaran_id,status,diserahkan_pada',
                'resep.items:id,resep_id,obat_id,jumlah,aturan_pakai',
                'resep.items.obat:id,nama,satuan',
            ]);

        if ($request->user()->role === 'dokter') {
            $visitsQuery->where('staff_id', $request->user()->staff_id);
        }

        $pendaftarans = $visitsQuery
            ->orderByDesc('tanggal_kunjungan')
            ->orderByDesc('jam')
            ->orderByDesc('id')
            ->paginate(10);

        return view('pasien.riwayat.show', [
            'pasien' => $pasien,
            'pendaftarans' => $pendaftarans,
        ]);
    }

    private function searchSessionKey(User $user): string
    {
        return "patient_history_search.{$user->role}.{$user->id}";
    }

    private function indexRoute(User $user): string
    {
        return match ($user->role) {
            'petugas' => 'petugas.pasien.index',
            'dokter' => 'dokter.pasien.index',
            default => abort(403),
        };
    }
}
