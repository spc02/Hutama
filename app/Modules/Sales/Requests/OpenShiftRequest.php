<?php

namespace App\Modules\Sales\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpenShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'starting_cash' => ['required', 'numeric', 'min:0'],
            'shift_name' => ['required', 'string', 'max:50'],
            'staff_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
