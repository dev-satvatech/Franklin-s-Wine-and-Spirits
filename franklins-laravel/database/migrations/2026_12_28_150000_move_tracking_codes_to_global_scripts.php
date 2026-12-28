<?php

use App\Services\Settings\OptionService;
use Illuminate\Database\Migrations\Migration;

/*
 * The fields for Google Analytics, Tag Manager and Facebook became Global Head, Body Start and Body End Scripts (owner
 * request 2026-12-28). Codes that were already pasted move to where they were on the page: scripts to the head,
 * <noscript> parts to the start of the body.
 */
return new class extends Migration
{
    private const OLD = ['tracking_google_analytics', 'tracking_google_tag_manager', 'tracking_facebook'];

    /** A whole script or comment stays in the head; a whole <noscript>, with Google's comments around it, moves. */
    private const PARTS = '~<script\b[^>]*>.*?</script\s*>'
        .'|(?<noscript>(?:<!--(?:(?!-->).)*\(noscript\)(?:(?!-->).)*-->\s*)?<noscript\b[^>]*>.*?</noscript\s*>(?:\s*<!--(?:(?!-->).)*\(noscript\)(?:(?!-->).)*-->)?)'
        .'|<!--.*?-->~is';

    public function up(): void
    {
        $options = app(OptionService::class);
        $code = implode("\n", array_filter(array_map(fn ($value) => is_string($value) ? trim($value) : '', $options->many(self::OLD))));
        if ($code !== '') {
            $noscript = [];
            $head = preg_replace_callback(self::PARTS, function (array $part) use (&$noscript) {
                if (($part['noscript'] ?? '') === '') {
                    return $part[0];
                }
                $noscript[] = $part['noscript'];

                return '';
            }, $code);
            $options->add('tracking_head_scripts', trim($head));
            $options->add('tracking_body_start_scripts', implode("\n", $noscript));
        }
        foreach (self::OLD as $key) {
            $options->delete($key);
        }
    }

    /** The codes stay in the new options: which provider each came from is not known any more. */
    public function down(): void {}
};
