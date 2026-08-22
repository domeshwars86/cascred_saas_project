<?php

namespace App\Domains\Loan\Http\Requests;

use App\Domains\Loan\Models\Loan;
use App\Domains\Settings\Models\CompanySetting;
use App\Domains\Shared\Services\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Loan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();
        $setting = CompanySetting::where('company_id', $companyId)->first();

        return [
            'branch_id' => [
                'required',
                'integer',
                // Explicitly scoped to the current company, not just "must
                // exist somewhere" - a bare exists:branches,id would let a
                // request reference another company's branch by id.
                Rule::exists('branches', 'id')->where('company_id', $companyId),
            ],
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('company_id', $companyId),
            ],
            'principal_amount' => [
                'required',
                'numeric',
                // Falls back to the global "at least 1" floor when the
                // company hasn't set its own min_loan_amount - CompanySetting
                // narrows the bound, it never has to be present to have one.
                'min:'.($setting?->min_loan_amount ?? '1'),
                ...($setting?->max_loan_amount ? ['max:'.$setting->max_loan_amount] : []),
            ],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tenure_months' => ['required', 'integer', 'min:1', 'max:360'],
        ];
    }
}
