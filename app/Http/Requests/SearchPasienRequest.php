<?php

namespace App\Http\Requests;

use App\Models\Pasien;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SearchPasienRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('viewAny', Pasien::class);

        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.string' => 'Pencarian harus berupa teks.',
            'q.max' => 'Pencarian maksimal 255 karakter.',
        ];
    }
}
