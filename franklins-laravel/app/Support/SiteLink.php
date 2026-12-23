<?php

namespace App\Support;

/** A link staff type in: a page of this site ("/deals") or a full web address. */
class SiteLink
{
    /** http(s), or a page of this site. Never javascript:, and no "//other-site" or "/\other-site". */
    public const RULE = 'regex:~^(https?://[^\s/\\\\][^\s\\\\]*|/(?!/)[^\s\\\\]*)$~i';

    public const MESSAGE = 'Enter a full address starting with https://, or a page of this website starting with /, for example /deals.';

    /** As a full address, whether it was saved as one or as a page of this site. */
    public static function url(?string $link): ?string
    {
        return $link !== null && str_starts_with($link, '/') ? url($link) : $link;
    }
}
