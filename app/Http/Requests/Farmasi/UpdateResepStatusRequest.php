<?php

namespace App\Http\Requests\Farmasi;

use App\Models\Resep;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateResepStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                Resep::STATUS_DIRACIK,
                Resep::STATUS_SIAP_DIAMBIL,
                Resep::STATUS_SELESAI,
            ])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status resep wajib dipilih.',
            'status.in' => 'Status resep yang dipilih tidak valid.',
        ];
    }
}
