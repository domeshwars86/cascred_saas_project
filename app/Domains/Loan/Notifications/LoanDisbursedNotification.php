<?php

namespace App\Domains\Loan\Notifications;

use App\Domains\Loan\Models\Loan;
use App\Models\User;
use Illuminate\Notifications\Notification;

class LoanDisbursedNotification extends Notification
{
    public function __construct(
        public readonly Loan $loan,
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
            'loan_id' => $this->loan->id,
            'loan_number' => $this->loan->loan_number,
            'principal_amount' => (string) $this->loan->principal_amount,
            'message' => "Loan {$this->loan->loan_number} was disbursed.",
        ];
    }
}
