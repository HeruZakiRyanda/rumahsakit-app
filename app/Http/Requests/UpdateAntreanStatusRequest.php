<?php

namespace App\Http\Requests;

use App\Models\Pendaftaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateAntreanStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pendaftaran = $this->route('pendaftaran');

        if (! $pendaftaran instanceof Pendaftaran) {
            return false;
        }

        Gate::authorize('completeExamination', $pendaftaran);

        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([Pendaftaran::STATUS_SELESAI])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status antrean wajib diisi.',
            'status.in' => 'Status antrean hanya dapat ditandai selesai melalui aksi ini.',
        ];
    }
}
