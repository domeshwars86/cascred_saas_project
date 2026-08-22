<?php

namespace App\Domains\Employee\Http\Requests;

use App\Domains\Employee\Models\Employee;
use App\Domains\Shared\Services\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Employee::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'name' => ['required', 'string', 'max:255'],
            // Unique globally, not per-company: email identifies a User
            // account, and a User account is not itself company-scoped
            // the way Employee/Customer/Loan records are.
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'designation' => ['required', 'string', 'max:255'],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('company_id', $companyId),
            ],
            'role_id' => [
                'nullable',
                'integer',
                Rule::exists('roles', 'id')->where('company_id', $companyId),
            ],
        ];
    }
}
