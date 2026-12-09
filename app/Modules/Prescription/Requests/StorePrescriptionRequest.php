<?php

namespace App\Modules\Prescription\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'action_mode' => ['nullable', 'in:register,dispense'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'patient_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'pharmacist_id' => ['nullable', 'exists:pharmacists,id'],
            'prescription_date' => ['required', 'date'],
            'patient_age' => ['nullable', 'integer', 'min:0'],
            'patient_gender' => ['nullable', 'string', 'in:L,P'],
            'patient_address' => ['nullable', 'string'],
            'staff_name' => ['nullable', 'string', 'max:100'],
            'warehouse_location' => ['nullable', 'string', 'max:50'],
            'sales_channel' => ['nullable', 'string', 'max:50'],
            'r_groups' => ['nullable', 'array'],
            'r_groups.*.r_number' => ['nullable', 'string', 'max:30'],
            'r_groups.*.pharmacy_fee' => ['nullable', 'numeric', 'min:0'],
            'r_groups.*.notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity_prescribed' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_id' => ['nullable', 'exists:product_units,id'],
            'items.*.price_option' => ['nullable', 'string', 'in:resep,reguler,grosir,custom'],
            'items.*.dosage_instructions' => ['required', 'string', 'max:255'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_type' => ['nullable', 'string', 'in:nominal,percent'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.item_notes' => ['nullable', 'string', 'max:255'],
            'items.*.etiket_type' => ['nullable', 'string', 'in:putih,biru'],
            'items.*.etiket_shake' => ['nullable', 'boolean'],
            'items.*.r_number' => ['nullable', 'string', 'max:30'],
            'payment_method' => ['nullable', 'in:cash,qris,transfer,debit,credit,split'],
            'discount_type' => ['nullable', 'in:none,nominal,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'extra_fee' => ['nullable', 'numeric', 'min:0'],
            'external_invoice_code' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'print_receipt' => ['nullable', 'boolean'],
            'payment_details' => ['nullable', 'array'],
            'payment_details.*.method' => ['nullable', 'string'],
            'payment_details.*.amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
