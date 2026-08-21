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
        ];
    }
}
