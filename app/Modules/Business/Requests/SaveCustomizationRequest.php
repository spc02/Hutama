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
            'active_tab' => ['nullable', 'string', 'in:struk,pajak,qris,ai,backup'],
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
            'backup_enabled' => ['nullable', 'boolean'],
            'backup_frequency' => ['nullable', 'string', 'in:hourly,daily,weekly'],
            'backup_day_of_week' => ['nullable', 'integer', 'min:0', 'max:6'],
            'backup_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'backup_retention' => ['nullable', 'integer', 'min:1', 'max:365'],
            'backup_destinations' => ['nullable', 'array'],
            'backup_destinations.*' => ['string', 'in:local,email,google_drive,custom_path'],
            'backup_email' => ['nullable', 'string', 'max:255'],
            'backup_gdrive_mode' => ['nullable', 'string', 'in:webhook,service_account'],
            'backup_gdrive_webhook_url' => ['nullable', 'url', 'max:500'],
            'backup_gdrive_folder_id' => ['nullable', 'string', 'max:150'],
            'backup_gdrive_service_account_json' => ['nullable', 'string', 'max:10000'],
            'backup_custom_path' => ['nullable', 'string', 'max:500'],
        ];
    }
}
