<?php

namespace App\Services\Emails;

use App\Mail\TemplateMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Sends an email unless an admin switched it off. What it is about is already saved, so a failure is logged and never an error page. */
class EmailSender
{
    public function __construct(private readonly EmailTemplates $templates) {}

    /** @param  array<string, mixed>  $about  for the log: which order, booking or claim */
    public function send(string $to, TemplateMail $mail, array $about = []): EmailResult
    {
        if (! $this->templates->enabled($mail->template())) {
            return EmailResult::Off;
        }

        try {
            Mail::to($to)->send($mail);

            return EmailResult::Sent;
        } catch (Throwable $e) {
            Log::error('Email failed: '.$mail->template()->label(), $about + ['error' => $e->getMessage()]);

            return EmailResult::Failed;
        }
    }
}
