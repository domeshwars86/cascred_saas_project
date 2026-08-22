<?php

namespace App\Domains\Shared\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

/**
 * Placeholder recipient-selection for loan/payment lifecycle
 * notifications: every Admin-role user in the company. There is no
 * loan-officer/employee-assignment concept yet (which loan belongs to
 * which staff member), so "notify the company's admins" is the most
 * defensible default for this first notification slice - not a
 * permanent design. Centralized here so all four listeners
 * (LoanApproved/Rejected/Disbursed, PaymentReceived) share one
 * definition rather than repeating the same query four times.
 */
class CompanyAdminRecipients
{
    /**
     * @return Collection<int, User>
     */
    public function forCompany(int $companyId): Collection
    {
        // Checked explicitly rather than letting Spatie's role() scope
        // throw RoleDoesNotExist when no company has ever had its default
        // roles seeded (or hasn't yet, e.g. mid-onboarding): a
        // notification-recipient lookup failing must never be able to
        // break the loan/payment action it's attached to - "nobody to
        // notify" is a valid, unremarkable outcome here, not an error.
        if (! Role::where('name', 'Admin')->where('guard_name', 'web')->where('company_id', $companyId)->exists()) {
            return collect();
        }

        return User::where('company_id', $companyId)->role('Admin')->get();
    }
}
