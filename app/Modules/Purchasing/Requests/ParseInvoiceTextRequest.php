<?php

namespace App\Modules\Purchasing\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ParseInvoiceTextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'faktur_text' => ['nullable', 'string', 'max:200000'],
            'faktur_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'faktur_images' => ['nullable', 'array', 'max:10'],
            'faktur_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'use_ai' => ['nullable', 'boolean'],
            'default_ppn_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
