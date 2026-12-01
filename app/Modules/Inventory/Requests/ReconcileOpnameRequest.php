<?php

namespace App\Modules\Inventory\Requests;

use App\Modules\Inventory\Models\StockOpname;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReconcileOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $opname = $this->route('opname');
        $opnameId = $opname instanceof StockOpname ? $opname->id : (int) $opname;

        return [
            'action' => ['nullable', 'in:save_draft,approve'],
            'items' => ['sometimes', 'array'],
            'items.*.id' => [
                'required',
                Rule::exists('stock_opname_items', 'id')->where('stock_opname_id', $opnameId),
            ],
            'items.*.physical_stock' => ['required', 'numeric', 'min:0'],
            'items.*.batch_number' => ['nullable', 'string', 'max:100'],
            'items.*.expired_date' => ['nullable', 'date'],
            'items.*.reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
