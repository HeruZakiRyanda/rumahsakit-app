<?php

namespace App\Http\Requests\Dokter;

use App\Models\Pendaftaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StorePemeriksaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pendaftaran = $this->route('pendaftaran');

        if (! $pendaftaran instanceof Pendaftaran) {
            return false;
        }

        Gate::authorize('recordExamination', $pendaftaran);

        return true;
    }

    public function rules(): array
    {
        return [
            'keluhan' => ['required', 'string', 'max:10000'],
            'diagnosis' => ['required', 'string', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'keluhan.required' => 'Keluhan pasien wajib diisi.',
            'keluhan.string' => 'Keluhan pasien harus berupa teks.',
            'keluhan.max' => 'Keluhan pasien maksimal 10.000 karakter.',
            'diagnosis.required' => 'Diagnosis wajib diisi.',
            'diagnosis.string' => 'Diagnosis harus berupa teks.',
            'diagnosis.max' => 'Diagnosis maksimal 10.000 karakter.',
        ];
    }
}
