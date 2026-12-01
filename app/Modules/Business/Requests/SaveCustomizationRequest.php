<?php

namespace App\Modules\Business\Requests;

use App\Modules\User\Services\AccessControlService;
use Illuminate\Foundation\Http\FormRequest;

class SaveCustomizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if (! AccessControlService::can($user, 'settings.payment') && $this->has('qris_static_payload')) {
            return false;
        }

        if (! AccessControlService::can($user, 'settings.integrations') && $this->hasAny([
            'groq_api_key',
            'groq_text_model',
            'groq_vision_model',
            'gemini_api_key',
            'gemini_model',
            'openai_api_key',
            'openai_model',
            'ai_provider_order',
        ])) {
            return false;
        }

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'active_tab' => ['nullable', 'string', 'in:struk,pajak,qris,ai'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'receipt_header' => ['nullable', 'string', 'max:255'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'qris_static_payload' => ['nullable', 'string', 'max:1000'],
            'wa_promo_template' => ['nullable', 'string', 'max:1000'],
            'wa_report_template' => ['nullable', 'string', 'max:1000'],
            'sales_ppn_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'hr_late_deduction_per_day' => ['nullable', 'numeric', 'min:0'],
            'pos_require_open_shift' => ['nullable', 'in:0,1'],
            'groq_api_key' => ['nullable', 'string', 'max:2000'],
            'groq_text_model' => ['nullable', 'string', 'max:150'],
            'groq_vision_model' => ['nullable', 'string', 'max:150'],
            'gemini_api_key' => ['nullable', 'string', 'max:2000'],
            'gemini_model' => ['nullable', 'string', 'max:150'],
            'openai_api_key' => ['nullable', 'string', 'max:2000'],
            'openai_model' => ['nullable', 'string', 'max:150'],
            'ai_provider_order' => ['nullable', 'string', 'max:100'],
        ];
    }
}
