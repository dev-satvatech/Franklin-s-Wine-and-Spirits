<?php

namespace App\Mail;

use App\Services\Emails\MailSettings;
use App\Services\Emails\RenderedEmail;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An email with sample data, sent from the Emails page to see how it arrives. */
class TestMail extends Mailable
{
    public function __construct(private readonly RenderedEmail $email) {}

    public function envelope(): Envelope
    {
        $replyTo = app(MailSettings::class)->replyTo();

        return new Envelope(replyTo: $replyTo ? [$replyTo] : [], subject: '[Test] '.$this->email->subject);
    }

    public function content(): Content
    {
        return new Content(text: 'components.emails.finished-text', with: ['text' => $this->email->text], htmlString: $this->email->html);
    }
}
