<?php

namespace App\Services\Emails;

use App\Mail\TestMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Sends a test email to one address and says what happened. */
class TestEmails
{
    public function __construct(private readonly MailSettings $settings) {}

    /** @throws ValidationException with the reason, when the mail server doesn't take it */
    public function send(string $to, RenderedEmail $email): string
    {
        $real = $this->settings->sendsForReal();
        try {
            Mail::to($to)->send(new TestMail($email));
        } catch (Throwable $e) {
            Log::error('Test email failed', ['error' => $e->getMessage()]);
            throw ValidationException::withMessages(['to' => 'The email could not be sent. Check the mail server on the Email settings tab.']);
        }

        return $real ? "Test email sent to {$to}" : 'No mail server is set up, so the test was only written to the log file';
    }
}
