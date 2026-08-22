<?php

namespace App\Domains\Payment\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization needs the specific Loan (PaymentPolicy::create's
        // second argument), which isn't available inside a FormRequest in
        // the same clean way it is in the controller - the controller
        // performs the real check via $this->authorize(). This just
        // requires authentication, matching the route middleware.
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', new Enum(PaymentMethod::class)],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            // Only meaningful over the API (PaymentApiController) - a
            // human clicking "Record Payment" once in the browser doesn't
            // have the automatic-retry problem an API client/webhook
            // redelivery does (CLAUDE.md #22). Harmless and unused for the
            // web form, which never submits it - shared here rather than a
            // near-duplicate FormRequest just for this one extra field.
            'idempotency_key' => ['nullable', 'string', 'max:255'],
        ];
    }
}
