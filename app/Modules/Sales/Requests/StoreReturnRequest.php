<?php

namespace App\Modules\Sales\Requests;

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
            'sale_id' => ['required', 'exists:sales,id'],
            'compensation_type' => ['nullable', 'in:money,goods'],
            'refund_method' => ['required_if:compensation_type,money', 'nullable', 'in:cash,transfer'],
            'difference_payment_method' => ['nullable', 'in:cash,transfer'],
            'exchange_notes' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => ['required', 'exists:sale_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'items.*.refund_price' => ['nullable', 'numeric', 'min:0'],
            'replacement_items' => ['nullable', 'array'],
            'replacement_items.*.product_id' => ['required_with:replacement_items', 'exists:products,id'],
            'replacement_items.*.quantity' => ['required_with:replacement_items', 'numeric', 'min:0.01'],
            'replacement_items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
