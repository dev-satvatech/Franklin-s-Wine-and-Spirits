<?php

namespace App\Services\Emails;

use App\Enums\EmailTemplate;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\HtmlString;

/** The emails with a link that opens an account. They are notifications, and can't be switched off. */
class AccountEmails
{
    public function __construct(private readonly EmailTemplates $templates, private readonly MailSettings $settings) {}

    public function verify(User $user, string $url): MailMessage
    {
        return $this->message(EmailTemplate::VerifyEmail, $url, $user, (int) config('auth.verification.expire', 60));
    }

    public function reset(User $user, string $token): MailMessage
    {
        return $this->message(EmailTemplate::ResetPassword, route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]), $user, $this->resetMinutes());
    }

    public function finish(User $user, string $token, int $orderNumber): MailMessage
    {
        $url = route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset(), 'new' => 1]);

        return $this->message(EmailTemplate::FinishAccount, $url, $user, $this->resetMinutes(), $orderNumber);
    }

    /** @return array{0: string, 1: string} the block with the button, and the words on it */
    public static function button(EmailTemplate $template): array
    {
        return [$template->requiredBlock(), match ($template) {
            EmailTemplate::VerifyEmail => 'Verify Email Address',
            EmailTemplate::ResetPassword => 'Reset Password',
            EmailTemplate::FinishAccount => 'Set your password',
        }];
    }

    private function message(EmailTemplate $template, string $url, User $user, int $minutes, ?int $orderNumber = null): MailMessage
    {
        [$block, $label] = self::button($template);
        $email = $this->templates->render($template, EmailContent::account($block, $label, $url, $user->user_first_name, $minutes, $orderNumber));
        $message = (new MailMessage)->subject($email->subject)->action($label, $url)
            ->view(['html' => new HtmlString($email->html), 'text' => 'components.emails.finished-text'], ['text' => $email->text]);
        $replyTo = $this->settings->replyTo();

        return $replyTo ? $message->replyTo($replyTo->address, $replyTo->name) : $message;
    }

    private function resetMinutes(): int
    {
        return (int) config('auth.passwords.users.expire');
    }
}
