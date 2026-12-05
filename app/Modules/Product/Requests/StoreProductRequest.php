<?php

namespace App\Modules\Product\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'generic_name' => ['nullable', 'string', 'max:255'],
            'product_category_id' => ['nullable', 'exists:product_categories,id'],
            'margin_category_id' => ['nullable', 'exists:margin_categories,id'],
            'product_class_id' => ['nullable', 'exists:product_classes,id'],
            'base_unit_id' => ['required', 'exists:product_units,id'],
            'buy_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'min:0'],
            'drug_class' => ['nullable', 'in:bebas,bebas_terbatas,keras,psikotropika,narkotika,prekursor,oot'],
            'requires_prescription' => ['nullable', 'boolean'],
            'rack_location' => ['nullable', 'string', 'max:50'],
        ];
    }
}
