<?php

namespace App\Policies;

use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PendaftaranPolicy
{
    public function recordExamination(User $user, Pendaftaran $pendaftaran): Response
    {
        if ($user->role !== 'dokter' || $user->staff_id === null) {
            return Response::denyWithStatus(403);
        }

        if (
            (int) $user->staff_id !== (int) $pendaftaran->staff_id
            || ! in_array($pendaftaran->status, [
                Pendaftaran::STATUS_DILAYANI,
                Pendaftaran::STATUS_SELESAI,
            ], true)
        ) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function createPrescription(User $user, Pendaftaran $pendaftaran): Response
    {
        if ($user->role !== 'dokter' || $user->staff_id === null) {
            return Response::denyWithStatus(403);
        }

        if (
            (int) $user->staff_id !== (int) $pendaftaran->staff_id
            || $pendaftaran->status !== Pendaftaran::STATUS_SELESAI
            || $pendaftaran->resep()->exists()
        ) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function completeExamination(User $user, Pendaftaran $pendaftaran): Response
    {
        if ($user->role === 'petugas') {
            return Response::allow();
        }

        if ($user->role === 'dokter' && $user->staff_id !== null) {
            return (int) $user->staff_id === (int) $pendaftaran->staff_id
                ? Response::allow()
                : Response::denyAsNotFound();
        }

        return Response::denyWithStatus(403);
    }
}
