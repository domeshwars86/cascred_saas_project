<?php

namespace App\Domains\Payment\Listeners;

use App\Domains\Payment\Events\PaymentReceived;
use App\Domains\Payment\Notifications\PaymentReceivedNotification;
use App\Domains\Shared\Services\CompanyAdminRecipients;
use Illuminate\Support\Facades\Notification;

class NotifyAdminsOfPaymentReceived
{
    public function __construct(
        private readonly CompanyAdminRecipients $recipients,
    ) {}

    public function handle(PaymentReceived $event): void
    {
        Notification::send(
            $this->recipients->forCompany($event->payment->company_id),
            new PaymentReceivedNotification($event->payment),
        );
    }
}
