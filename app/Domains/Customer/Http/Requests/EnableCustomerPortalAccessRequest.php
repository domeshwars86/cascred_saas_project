<?php

namespace App\Domains\Customer\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class EnableCustomerPortalAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::CustomerPortalManage->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Unique across ALL companies, not scoped to this one -
            // customer_accounts.email is a single global login namespace
            // (the 'customer' guard looks a session up by this column
            // alone, with no company context available yet at that
            // point), the same reason App\Models\User's own email column
            // is globally unique rather than unique-per-company.
            'email' => ['required', 'email', 'unique:customer_accounts,email'],
        ];
    }
}
