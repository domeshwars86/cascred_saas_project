<?php

namespace App\Domains\Customer\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Laravel's built-in Illuminate\Auth\Notifications\ResetPassword always
 * links to route('password.reset', ...) - the staff route (routes/
 * auth.php), since it has no notion of a second guard/broker existing.
 * CustomerAccount::sendPasswordResetNotification() dispatches this
 * instead, pointing at the portal's own named route so a customer's
 * reset link never lands on the staff login flow.
 */
class CustomerAccountResetPassword extends Notification
{
    public function __construct(
        public readonly string $token,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('portal.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject(__('Set Your Password'))
            ->line(__('You can set your password for the CasCred customer portal using the button below.'))
            ->action(__('Set Password'), $url)
            ->line(__('This password set/reset link will expire in :count minutes.', ['count' => (string) config('auth.passwords.customer_accounts.expire')]))
            ->line(__('If you did not expect this, no further action is required.'));
    }
}
