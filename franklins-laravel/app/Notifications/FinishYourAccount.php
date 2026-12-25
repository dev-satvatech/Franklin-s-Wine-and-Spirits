<?php

namespace App\Notifications;

use App\Services\Emails\AccountEmails;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent after a guest order: one link that sets the password and, because it was opened from this inbox, confirms the email. */
class FinishYourAccount extends Notification
{
    public function __construct(public string $token, public int $orderNumber) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return app(AccountEmails::class)->finish($notifiable, $this->token, $this->orderNumber);
    }
}
