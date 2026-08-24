<?php

namespace App\Domains\EMI\Notifications;

use App\Domains\EMI\Models\EmiInstallment;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Database channel only, same as every other notification in this app
 * (App\Domains\{Loan,Payment}\Notifications) - see those classes'
 * docblocks for why (no real Email/SMS provider credentials in this
 * environment yet).
 */
class EmiInstallmentOverdueNotification extends Notification
{
    public function __construct(
        public readonly EmiInstallment $installment,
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
        $loan = $this->installment->loan;

        return [
            'loan_id' => $loan->id,
            'loan_number' => $loan->loan_number,
            'installment_number' => $this->installment->installment_number,
            'penalty_amount' => (string) $this->installment->penalty_amount,
            'message' => "Installment #{$this->installment->installment_number} on loan {$loan->loan_number} is overdue.",
        ];
    }
}
