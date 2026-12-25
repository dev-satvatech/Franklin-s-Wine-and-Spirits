<?php

namespace App\Services\Emails;

/** What fills the {{variables}} of one email. */
final readonly class EmailValues
{
    /**
     * @param  array<string, string>  $variables  plain text, escaped when it is put in
     * @param  array<string, string>  $blocks  finished HTML; empty when it doesn't apply
     * @param  array{label: string, url: string}|null  $link  written out below the text, for who can't press the button
     */
    public function __construct(public array $variables, public array $blocks, public ?array $link = null) {}
}
