<?php

namespace App\Modules\Sales\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'staff_name' => ['nullable', 'string', 'max:100'],
            'prescription_id' => ['nullable', 'integer', 'exists:prescriptions,id'],
            'sale_type' => ['nullable', 'string', 'in:regular,prescription,otc'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric'],
            'discount_amount' => ['nullable', 'numeric'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'in:cash,qris,debit,transfer,credit,split'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'payment_details' => ['nullable', 'array'],
            'payment_details.*.method' => ['nullable', 'string', 'max:50'],
            'payment_details.*.amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'held_cart_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
