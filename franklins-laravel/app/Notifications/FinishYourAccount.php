<?php

namespace App\Notifications;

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
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset(), 'new' => 1]);

        return (new MailMessage)
            ->subject('Finish your account at '.config('store.name'))
            ->greeting('See your order in your account')
            ->line("Order #{$this->orderNumber} was placed with this email address. Set a password to confirm your email and see the order in your account.")
            ->action('Set your password', $url)
            ->line('This link works for '.config('auth.passwords.users.expire').' minutes. After that, choose "Forgot your password?" on the sign-in page to get a new one.')
            ->line('If you didn\'t place this order, you can ignore this email.')
            ->salutation(config('store.name'));
    }
}
