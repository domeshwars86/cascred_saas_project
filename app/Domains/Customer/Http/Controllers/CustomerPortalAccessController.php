<?php

namespace App\Domains\Customer\Http\Controllers;

use App\Domains\Customer\Actions\EnableCustomerPortalAccessAction;
use App\Domains\Customer\Http\Requests\EnableCustomerPortalAccessRequest;
use App\Domains\Customer\Models\Customer;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class CustomerPortalAccessController extends Controller
{
    public function store(
        Customer $customer,
        EnableCustomerPortalAccessRequest $request,
        EnableCustomerPortalAccessAction $action,
    ): RedirectResponse {
        if ($customer->portalAccount !== null) {
            // Not a validation error against the submitted email - the
            // problem is the customer already has an account at all,
            // regardless of what email was typed. customer_accounts'
            // unique customer_id constraint would catch this too, but as
            // a raw QueryException, not a clean redirect-with-message.
            return back()->withErrors(['email' => 'This customer already has portal access.']);
        }

        $action->handle($customer, $request->validated('email'));

        return redirect()->route('customers.edit', $customer)
            ->with('status', 'Portal access enabled - a password setup link has been sent.');
    }
}
