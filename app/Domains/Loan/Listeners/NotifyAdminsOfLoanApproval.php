<?php

namespace App\Domains\Loan\Listeners;

use App\Domains\Loan\Events\LoanApproved;
use App\Domains\Loan\Notifications\LoanApprovedNotification;
use App\Domains\Shared\Services\CompanyAdminRecipients;
use Illuminate\Support\Facades\Notification;

class NotifyAdminsOfLoanApproval
{
    public function __construct(
        private readonly CompanyAdminRecipients $recipients,
    ) {}

    public function handle(LoanApproved $event): void
    {
        Notification::send(
            $this->recipients->forCompany($event->loan->company_id),
            new LoanApprovedNotification($event->loan),
        );
    }
}
