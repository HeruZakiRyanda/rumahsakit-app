<?php

namespace App\Http\Requests;

use App\Models\Staff;
use Illuminate\Foundation\Http\FormRequest;

class CallNextPatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $staff = $this->route('staff');

        if ($user?->role === 'petugas') {
            return $staff instanceof Staff && $staff->posisi === 'Dokter';
        }

        return $user?->role === 'dokter'
            && $user->staff_id !== null
            && $staff === null;
    }

    public function rules(): array
    {
        return [];
    }
}
