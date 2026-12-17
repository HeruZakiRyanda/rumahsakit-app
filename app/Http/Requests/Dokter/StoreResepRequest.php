<?php

namespace App\Http\Requests\Dokter;

use App\Models\Pendaftaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreResepRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pendaftaran = $this->route('pendaftaran');

        if (! $pendaftaran instanceof Pendaftaran) {
            return false;
        }

        Gate::authorize('createPrescription', $pendaftaran);

        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.obat_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('obats', 'id')->where('aktif', true),
            ],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.aturan_pakai' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu obat wajib ditambahkan.',
            'items.array' => 'Daftar obat tidak valid.',
            'items.min' => 'Minimal satu obat wajib ditambahkan.',
            'items.max' => 'Maksimal 30 obat dapat ditambahkan.',
            'items.*.obat_id.required' => 'Obat wajib dipilih.',
            'items.*.obat_id.exists' => 'Obat yang dipilih tidak tersedia.',
            'items.*.obat_id.distinct' => 'Obat yang sama tidak boleh ditambahkan lebih dari sekali.',
            'items.*.jumlah.required' => 'Jumlah obat wajib diisi.',
            'items.*.jumlah.integer' => 'Jumlah obat harus berupa bilangan bulat.',
            'items.*.jumlah.min' => 'Jumlah obat minimal 1.',
            'items.*.jumlah.max' => 'Jumlah obat maksimal 100.000.',
            'items.*.aturan_pakai.required' => 'Aturan pakai wajib diisi.',
            'items.*.aturan_pakai.max' => 'Aturan pakai maksimal 500 karakter.',
        ];
    }
}
