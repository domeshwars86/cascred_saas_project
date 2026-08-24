<?php

namespace App\Domains\EMI\Listeners;

use App\Domains\EMI\Events\EMIOverdue;
use App\Domains\EMI\Notifications\EmiInstallmentOverdueNotification;
use App\Domains\Shared\Services\CompanyAdminRecipients;
use Illuminate\Support\Facades\Notification;

class NotifyAdminsOfInstallmentOverdue
{
    public function __construct(
        private readonly CompanyAdminRecipients $recipients,
    ) {}

    public function handle(EMIOverdue $event): void
    {
        Notification::send(
            $this->recipients->forCompany($event->installment->company_id),
            new EmiInstallmentOverdueNotification($event->installment),
        );
    }
}
