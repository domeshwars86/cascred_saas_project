<?php

namespace App\Domains\Payment\Notifications;

use App\Domains\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Notifications\Notification;

class PaymentReceivedNotification extends Notification
{
    public function __construct(
        public readonly Payment $payment,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'payment_id' => $this->payment->id,
            'loan_id' => $this->payment->loan_id,
            'amount' => (string) $this->payment->amount,
            'message' => "Payment of {$this->payment->amount} received on loan #{$this->payment->loan_id}.",
        ];
    }
}
