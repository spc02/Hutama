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
            'patient_name' => ['required', 'string', 'max:255'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'prescription_date' => ['required', 'date'],
            'patient_age' => ['nullable', 'integer', 'min:0'],
            'patient_gender' => ['nullable', 'string', 'in:L,P'],
            'patient_address' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity_prescribed' => ['required', 'numeric', 'min:0.01'],
            'items.*.dosage_instructions' => ['required', 'string', 'max:255'],
        ];
    }
}
