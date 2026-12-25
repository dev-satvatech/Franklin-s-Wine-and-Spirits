<?php

namespace App\Mail;

use App\Enums\EmailTemplate;
use App\Services\Emails\EmailTemplates;
use App\Services\Emails\EmailValues;
use App\Services\Emails\MailSettings;
use App\Services\Emails\RenderedEmail;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An email whose words admins can change on the Emails page. Send it with App\Services\Emails\EmailSender, which looks whether it is on. */
abstract class TemplateMail extends Mailable
{
    private ?RenderedEmail $rendered = null;

    abstract public function template(): EmailTemplate;

    abstract protected function values(): EmailValues;

    /** Who gets the answer when someone replies; null: the reply address of the Email settings. */
    protected function answerTo(): ?Address
    {
        return null;
    }

    public function envelope(): Envelope
    {
        $answerTo = $this->answerTo() ?? app(MailSettings::class)->replyTo();

        return new Envelope(replyTo: $answerTo ? [$answerTo] : [], subject: $this->rendered()->subject);
    }

    public function content(): Content
    {
        return new Content(text: 'components.emails.finished-text', with: ['text' => $this->rendered()->text], htmlString: $this->rendered()->html);
    }

    private function rendered(): RenderedEmail
    {
        return $this->rendered ??= app(EmailTemplates::class)->render($this->template(), $this->values());
    }
}
