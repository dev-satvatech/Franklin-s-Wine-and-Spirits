<?php

namespace App\Services\Emails;

use App\Enums\EmailTemplate;
use App\Models\EmailTemplateSetting;
use App\Models\User;
use App\Services\Settings\StoreDetails;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/** The words of every email, whether it is on, and putting the two together into an email that can be sent. One query per request. */
class EmailTemplates
{
    /** In every email, besides EmailTemplate::variables(). */
    public const STORE_VARIABLES = [
        'store_name' => 'Name of the store',
        'store_phone' => 'Phone number of the store',
        'store_address' => 'Address of the store',
        'website_url' => 'Address of the website',
    ];

    private const P = '<p style="margin:0 0 16px;">';

    /** Styles are on the tags themselves, because most mail apps ignore any other CSS. */
    private const STYLES = [
        '<p>' => self::P,
        '<h2>' => '<h2 style="margin:28px 0 8px;font-size:18px;line-height:1.3;font-weight:700;color:#5a192c;">',
        '<h3>' => '<h3 style="margin:24px 0 8px;font-size:16px;line-height:1.3;font-weight:700;color:#5a192c;">',
        '<h4>' => '<h4 style="margin:20px 0 8px;font-size:16px;line-height:1.3;font-weight:700;color:#43373c;">',
        '<ul>' => '<ul style="margin:0 0 16px;padding-left:24px;">',
        '<ol>' => '<ol style="margin:0 0 16px;padding-left:24px;">',
        '<blockquote>' => '<blockquote style="margin:0 0 16px;padding-left:16px;border-left:3px solid #e3dcdf;">',
        '<a href=' => '<a style="color:#5a192c;" href=',
    ];

    /** @var Collection<string, EmailTemplateSetting>|null by key */
    private ?Collection $saved = null;

    public function __construct(private readonly StoreDetails $store) {}

    public function setting(EmailTemplate $template): ?EmailTemplateSetting
    {
        $this->saved ??= EmailTemplateSetting::with('user')->get()->keyBy(fn (EmailTemplateSetting $row) => $row->getRawOriginal('email_template_key'));

        return $this->saved->get($template->value);
    }

    public function enabled(EmailTemplate $template): bool
    {
        return ! $template->canBeDisabled() || ($this->setting($template)?->email_template_enabled ?? true);
    }

    public function words(EmailTemplate $template): EmailWords
    {
        $own = $this->setting($template);
        $default = EmailDefaults::for($template);

        return new EmailWords(
            $own?->email_template_subject ?? $default->subject,
            $own?->email_template_title ?? $default->title,
            $own?->email_template_body ?? $default->body,
        );
    }

    /** Words that are the same as the default are not stored, so they follow the default if that ever changes. */
    public function save(EmailTemplate $template, EmailWords $words, User $staff): void
    {
        $default = EmailDefaults::for($template);
        $this->store($template, $staff, [
            'email_template_subject' => $words->subject === $default->subject ? null : $words->subject,
            'email_template_title' => $words->title === $default->title ? null : $words->title,
            'email_template_body' => $words->body === $default->body ? null : $words->body,
        ]);
    }

    /** The default words again. Whether the email is on stays as it is. */
    public function reset(EmailTemplate $template, User $staff): void
    {
        $this->store($template, $staff, ['email_template_subject' => null, 'email_template_title' => null, 'email_template_body' => null]);
    }

    public function setEnabled(EmailTemplate $template, bool $enabled, User $staff): void
    {
        $this->store($template, $staff, ['email_template_enabled' => $enabled || ! $template->canBeDisabled()]);
    }

    /** The email as it is sent. Changed words that can't be used are logged and replaced by the default, so no email is lost. */
    public function render(EmailTemplate $template, EmailValues $values): RenderedEmail
    {
        if ($this->setting($template)?->hasOwnWords()) {
            try {
                $words = $this->words($template);
                if (($problems = $this->problems($template, $words)) === []) {
                    return $this->compose($words, $values);
                }
                $error = implode(' ', $problems);
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
            Log::error('Changed email words could not be used, the default was sent', ['template' => $template->value, 'error' => $error]);
        }

        return $this->compose(EmailDefaults::for($template), $values);
    }

    /** With these words, whatever is saved: for the preview and the test email. */
    public function compose(EmailWords $words, EmailValues $values): RenderedEmail
    {
        $store = $this->store->all();
        $variables = [
            'store_name' => $store['name'], 'store_phone' => $store['phone'], 'store_address' => $store['address'], 'website_url' => url('/'),
        ] + $values->variables;

        $title = $this->line($words->title, $variables);
        $body = $this->body($words->body, $variables, $values->blocks);

        return new RenderedEmail(
            $this->line($words->subject, $variables),
            view('emails.template', ['title' => $title, 'body' => $body, 'link' => $values->link])->render(),
            view('components.emails.text', ['title' => $title, 'body' => $this->text($body), 'store' => $store['name']])->render(),
        );
    }

    /**
     * What is wrong with the {{variables}} in these words.
     *
     * @return array<string, string> "subject", "title" or "body" => the first problem
     */
    public function problems(EmailTemplate $template, EmailWords $words): array
    {
        $variables = self::STORE_VARIABLES + $template->variables();
        $blocks = $template->blocks();
        $problems = [];

        foreach (['subject' => $words->subject, 'title' => $words->title, 'body' => $words->body] as $field => $text) {
            preg_match_all('/\{\{(.*?)\}\}/s', $text, $found);
            foreach ($found[1] as $inside) {
                $name = trim(html_entity_decode(strip_tags($inside), ENT_QUOTES | ENT_HTML5));
                $problems[$field] ??= match (true) {
                    ! isset($variables[$name]) && ! isset($blocks[$name]) => "“{{{$name}}}” is not a variable of this email. Pick one from the list.",
                    trim($inside) !== $name => "Remove the formatting inside “{{{$name}}}”.",
                    isset($blocks[$name]) && $field !== 'body' => "“{{{$name}}}” can only be used in the text of the email.",
                    default => null,
                };
            }
            if (preg_match('/\{\{|\}\}/', preg_replace('/\{\{.*?\}\}/s', '', $text))) {
                $problems[$field] ??= 'A variable is not complete. Write it like {{store_name}}.';
            }
        }

        // What is left after taking out the blocks that stand alone must not have another one.
        $rest = preg_replace('/<p>\s*\{\{\s*\w+\s*\}\}\s*<\/p>/', '', $words->body);
        foreach (array_keys($blocks) as $name) {
            if (preg_match('/\{\{\s*'.$name.'\s*\}\}/', $rest)) {
                $problems['body'] ??= "Put “{{{$name}}}” on a line of its own, without formatting.";
            }
        }
        $required = $template->requiredBlock();
        if ($required !== null && ! preg_match('/\{\{\s*'.$required.'\s*\}\}/', $words->body)) {
            $problems['body'] ??= "Keep “{{{$required}}}” in the text. Without it nobody can open the link.";
        }

        return array_filter($problems);
    }

    /** @param  array<string, mixed>  $values */
    private function store(EmailTemplate $template, User $staff, array $values): void
    {
        EmailTemplateSetting::updateOrCreate(['email_template_key' => $template->value], $values + ['user_id' => $staff->getKey()]);
        $this->saved = null;
        Log::info('Email template changed', ['template' => $template->value, 'fields' => array_keys($values), 'staff' => $staff->getKey()]);
    }

    /** @param  array<string, string>  $variables */
    private function line(string $words, array $variables): string
    {
        $filled = preg_replace_callback('/\{\{\s*(\w+)\s*\}\}/', fn (array $m) => $variables[$m[1]] ?? '', $words);

        return trim(preg_replace('/\s+/u', ' ', $filled));
    }

    /**
     * Everything is filled in once, so {{…}} typed by a customer stays as they typed it.
     *
     * @param  array<string, string>  $variables
     * @param  array<string, string>  $blocks
     */
    private function body(string $html, array $variables, array $blocks): string
    {
        $value = fn (string $name) => nl2br(e($variables[$name] ?? ''), false);

        return preg_replace_callback(
            '/'.preg_quote(self::P, '/').'\s*\{\{\s*(\w+)\s*\}\}\s*<\/p>|\{\{\s*(\w+)\s*\}\}/',
            function (array $m) use ($value, $blocks) {
                if (isset($m[2])) {
                    return $value($m[2]);
                }

                return $blocks[$m[1]] ?? (($text = $value($m[1])) === '' ? '' : self::P.$text.'</p>');
            },
            strtr((string) RichText::html($html), self::STYLES),
        );
    }

    /** For mail apps that show no HTML. */
    private function text(string $html): string
    {
        $html = preg_replace_callback('/<a\b[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/s', fn (array $m) => $m[2].': '.$m[1], $html);
        $html = preg_replace('/\s+/u', ' ', $html);
        $html = preg_replace(['/<li\b[^>]*>/', '/<br\b[^>]*>|<\/(tr|li)>/', '/<\/(p|h\d|table|ul|ol|blockquote|div)>/', '/<\/t[dh]>/'], ['- ', "\n", "\n\n", ' '], $html);
        $lines = array_map(fn (string $line) => trim(preg_replace('/\s+/u', ' ', $line)), explode("\n", html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)));

        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
    }
}
