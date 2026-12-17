<?php

namespace App\Policies;

use App\Models\Pasien;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PasienPolicy
{
    public function viewAny(User $user): Response
    {
        if ($user->role === 'petugas' || ($user->role === 'dokter' && $user->staff_id !== null)) {
            return Response::allow();
        }

        return Response::denyWithStatus(403);
    }

    public function view(User $user, Pasien $pasien): Response
    {
        if ($user->role === 'petugas') {
            return Response::allow();
        }

        if (
            $user->role === 'dokter'
            && $user->staff_id !== null
            && $pasien->pendaftarans()
                ->where('staff_id', $user->staff_id)
                ->exists()
        ) {
            return Response::allow();
        }

        return $user->role === 'dokter'
            ? Response::denyAsNotFound()
            : Response::denyWithStatus(403);
    }
}
