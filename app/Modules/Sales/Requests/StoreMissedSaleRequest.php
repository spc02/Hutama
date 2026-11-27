<?php

namespace App\Modules\Sales\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMissedSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'requested_name' => ['required', 'string', 'max:150'],
            'product_id' => ['nullable', 'exists:products,id'],
            'qty_requested' => ['required', 'numeric', 'min:0.01'],
            'patient_contact' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
            'send_to_defecta' => ['nullable', 'boolean'],
        ];
    }
}
