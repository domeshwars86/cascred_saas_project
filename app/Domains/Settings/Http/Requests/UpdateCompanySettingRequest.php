<?php

namespace App\Domains\Settings\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::SettingsUpdate->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'default_interest_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'default_tenure_months' => ['nullable', 'integer', 'min:1', 'max:360'],
            'min_loan_amount' => ['nullable', 'numeric', 'min:0'],
            // gte:min_loan_amount only fires when both are present - two
            // absent fields, or only one supplied, are not a contradiction.
            'max_loan_amount' => ['nullable', 'numeric', 'min:0', 'gte:min_loan_amount'],
        ];
    }
}
