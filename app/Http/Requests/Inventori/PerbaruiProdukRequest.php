<?php

namespace App\Http\Requests\Inventori;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerbaruiProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['admin', 'gudang']) ?? false;
    }

    public function rules(): array
    {
        return [];
    }

    public function messages(): array
    {
        return [
            'stok_target.gte' => 'Stok target tidak boleh lebih kecil dari stok minimum.',
        ];
    }
}
