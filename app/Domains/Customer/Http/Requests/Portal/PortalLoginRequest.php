<?php

namespace App\Domains\Customer\Http\Requests\Portal;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The 'customer' guard's equivalent of the staff LoginRequest - same
 * shape (rate limiting, generic failure message), authenticating
 * against Auth::guard('customer') instead of the default guard. The
 * throttle key is prefixed 'portal|' so a customer and a staff member
 * who happened to share an email/IP combination would never share a
 * lockout counter - unlikely in practice, but the two login flows are
 * meant to be fully independent (CustomerAccount's docblock), not
 * accidentally coupled through a shared cache key.
 */
class PortalLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::guard('customer')->attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            Log::channel('security')->warning('Portal login failed', [
                'email' => $this->string('email')->value(),
                'ip' => $this->ip(),
            ]);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        Log::channel('security')->info('Portal login succeeded', [
            'email' => $this->string('email')->value(),
            'ip' => $this->ip(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        Log::channel('security')->warning('Portal login rate limited', [
            'email' => $this->string('email')->value(),
            'ip' => $this->ip(),
        ]);

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return 'portal|'.Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
