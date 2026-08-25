<?php

namespace App\Domains\Customer\Http\Controllers\Portal;

use App\Domains\Customer\Models\CustomerAccount;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalNewPasswordController extends Controller
{
    public function create(Request $request): View
    {
        return view('portal.auth.reset-password', ['request' => $request]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::broker('customer_accounts')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (CustomerAccount $account) use ($request) {
                $account->forceFill([
                    'password' => Hash::make($request->string('password')->value()),
                    'remember_token' => Str::random(60),
                    // The initial password sent on provisioning is
                    // deliberately unusable (EnableCustomerPortalAccessAction);
                    // successfully completing this flow is what proves the
                    // customer actually controls the email address, so it
                    // doubles as email verification.
                    'email_verified_at' => $account->email_verified_at ?? now(),
                ])->save();

                event(new PasswordReset($account));
            }
        );

        return $status == Password::PASSWORD_RESET
            ? redirect()->route('portal.login')->with('status', __($status))
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }
}
