<?php

namespace App\Modules\Business\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePharmacistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'stra_number' => ['required', 'string', 'max:100'],
            'sipa_number' => ['required', 'string', 'max:100'],
            'branch_id' => ['required', 'exists:branches,id'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'user_id' => ['nullable', 'exists:users,id'],
        ];
    }
}
