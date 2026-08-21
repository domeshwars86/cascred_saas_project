<?php

namespace App\Domains\Loan\Notifications;

use App\Domains\Loan\Models\Loan;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Database channel only for now - CLAUDE.md #33's other channels (Email,
 * SMS, WhatsApp, Push) need real provider integration and credentials
 * this environment doesn't have; adding a channel later only means
 * adding a method here (toMail(), etc.), not restructuring dispatch.
 */
class LoanApprovedNotification extends Notification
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
            'message' => "Loan {$this->loan->loan_number} was approved.",
        ];
    }
}
