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
            // Always required (defaults to 3 in the view) - unlike the
            // fields above, "no grace period configured" is not a
            // meaningful state; see UpdateCompanySettingDTO.
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:30'],
            // Capped at 100 - a "penalty" at or above the overdue amount
            // itself isn't a late fee, it's effectively doubling the debt,
            // and CLAUDE.md #43 (never disable safety mechanisms) argues
            // for a hard ceiling here rather than trusting free-form input.
            'penalty_rate_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
