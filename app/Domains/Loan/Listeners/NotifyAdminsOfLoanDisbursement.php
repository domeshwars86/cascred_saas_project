<?php

namespace App\Domains\Loan\Listeners;

use App\Domains\Loan\Events\LoanDisbursed;
use App\Domains\Loan\Notifications\LoanDisbursedNotification;
use App\Domains\Shared\Services\CompanyAdminRecipients;
use Illuminate\Support\Facades\Notification;

class NotifyAdminsOfLoanDisbursement
{
    public function __construct(
        private readonly CompanyAdminRecipients $recipients,
    ) {}

    public function handle(LoanDisbursed $event): void
    {
        Notification::send(
            $this->recipients->forCompany($event->loan->company_id),
            new LoanDisbursedNotification($event->loan),
        );
    }
}
