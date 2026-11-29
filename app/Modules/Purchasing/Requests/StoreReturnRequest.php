<?php

namespace App\Modules\Purchasing\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'purchase_invoice_id' => ['required', 'exists:purchase_invoices,id'],
            'return_date' => ['required', 'date'],
            'compensation_type' => ['nullable', 'in:money,goods'],
            'exchange_notes' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.product_batch_id' => ['nullable', 'exists:product_batches,id'],
            'items.*.batch_number' => ['nullable', 'string'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'items.*.buy_price' => ['required', 'numeric', 'min:0'],
            'replacement_items' => ['nullable', 'array'],
            'replacement_items.*.product_id' => ['required_with:replacement_items', 'exists:products,id'],
            'replacement_items.*.batch_number' => ['nullable', 'string', 'max:100'],
            'replacement_items.*.expired_date' => ['nullable', 'date'],
            'replacement_items.*.quantity' => ['required_with:replacement_items', 'numeric', 'min:0.01'],
            'replacement_items.*.buy_price' => ['required_with:replacement_items', 'numeric', 'min:0'],
        ];
    }
}
