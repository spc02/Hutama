<?php

namespace App\Modules\Purchasing\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'sales_name' => ['nullable', 'string', 'max:100'],
            'supplier_invoice_number' => ['required', 'string', 'max:100'],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'invoice_date' => ['required', 'date'],
            'receiving_location' => ['required', 'string', 'max:100'],
            'payment_type' => ['required', 'in:kredit,tunai'],
            'payment_term_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'due_date' => ['required', 'date'],
            'discount_type' => ['nullable', 'in:percent,tiered'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_1' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_3' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_reduces_hpp' => ['nullable', 'boolean'],
            'default_ppn_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cashback_amount' => ['nullable', 'numeric', 'min:0'],
            'other_cost_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'exists:product_units,id'],
            'items.*.conversion_factor' => ['nullable', 'numeric', 'min:0.0001'],
            'items.*.batch_number' => ['required', 'string', 'max:100'],
            'items.*.expired_date' => ['required', 'date', 'after:today'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.buy_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
