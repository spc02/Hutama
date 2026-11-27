<?php

namespace App\Modules\Purchasing\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDefectaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->has('items')) {
            return [
                'default_notes' => ['nullable', 'string', 'max:255'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.product_id' => ['required', 'exists:products,id'],
                'items.*.requested_qty' => ['required', 'numeric', 'min:0.01'],
                'items.*.preferred_supplier_id' => ['nullable', 'exists:suppliers,id'],
                'items.*.notes' => ['nullable', 'string', 'max:255'],
            ];
        }

        return [
            'product_id' => ['required', 'exists:products,id'],
            'requested_qty' => ['required', 'numeric', 'min:0.01'],
            'preferred_supplier_id' => ['nullable', 'exists:suppliers,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
