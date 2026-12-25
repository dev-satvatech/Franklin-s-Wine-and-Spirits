<?php

namespace App\Services\Emails;

/** A finished email, ready to send or to preview. */
final readonly class RenderedEmail
{
    public function __construct(public string $subject, public string $html, public string $text) {}
}
