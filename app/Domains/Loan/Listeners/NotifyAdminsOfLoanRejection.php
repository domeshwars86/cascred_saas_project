<?php

namespace App\Domains\Loan\Listeners;

use App\Domains\Loan\Events\LoanRejected;
use App\Domains\Loan\Notifications\LoanRejectedNotification;
use App\Domains\Shared\Services\CompanyAdminRecipients;
use Illuminate\Support\Facades\Notification;

class NotifyAdminsOfLoanRejection
{
    public function __construct(
        private readonly CompanyAdminRecipients $recipients,
    ) {}

    public function handle(LoanRejected $event): void
    {
        Notification::send(
            $this->recipients->forCompany($event->loan->company_id),
            new LoanRejectedNotification($event->loan),
        );
    }
}
