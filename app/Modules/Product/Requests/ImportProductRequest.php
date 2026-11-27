<?php

namespace App\Modules\Product\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:5120'],
            'csv_text' => ['nullable', 'string', 'max:2000000'],
        ];
    }
}
