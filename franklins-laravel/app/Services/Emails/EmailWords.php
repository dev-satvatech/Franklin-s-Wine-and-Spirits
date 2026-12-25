<?php

namespace App\Services\Emails;

/** What an admin can write in an email: the subject, the title in the colored band and the text (simple HTML, App\Support\RichText). */
final readonly class EmailWords
{
    public function __construct(public string $subject, public string $title, public string $body) {}
}
