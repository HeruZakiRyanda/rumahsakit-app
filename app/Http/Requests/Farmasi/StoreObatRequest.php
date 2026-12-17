<?php

namespace App\Http\Requests\Farmasi;

use Illuminate\Foundation\Http\FormRequest;

class StoreObatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255', 'unique:obats,nama'],
            'satuan' => ['required', 'string', 'max:40'],
            'stok' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama obat wajib diisi.',
            'nama.unique' => 'Nama obat sudah terdaftar.',
            'satuan.required' => 'Satuan obat wajib diisi.',
            'stok.required' => 'Stok obat wajib diisi.',
            'stok.integer' => 'Stok harus berupa bilangan bulat.',
            'stok.min' => 'Stok tidak boleh kurang dari 0.',
            'stok.max' => 'Stok maksimal 1.000.000.',
        ];
    }
}
