<?php

namespace App\Http\Controllers\Backend;

use App\Enums\EmailTemplate;
use App\Enums\EmailTemplateGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Emails\EmailWordsRequest;
use App\Http\Requests\Backend\Emails\TestEmailRequest;
use App\Services\Emails\EmailSamples;
use App\Services\Emails\EmailTemplates;
use App\Services\Emails\MailSettings;
use App\Services\Emails\TestEmails;
use App\Services\Settings\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** The Emails page: the words of every email the website sends, and whether it is sent (storeback.emails). */
class EmailTemplateController extends Controller
{
    public function __construct(private readonly EmailTemplates $templates, private readonly EmailSamples $samples) {}

    public function index(MailSettings $settings): View
    {
        $rows = array_map(fn (EmailTemplate $template) => $this->row($template), EmailTemplate::cases());

        return view('backend.emails.index', [
            'groups' => array_map(fn (EmailTemplateGroup $group) => [
                'group' => $group,
                'rows' => array_filter($rows, fn (array $row) => $row['template']->group() === $group),
            ], EmailTemplateGroup::cases()),
            'settings' => $settings,
        ]);
    }

    public function edit(Request $request, EmailTemplate $template, MailSettings $settings): View
    {
        $words = $this->templates->words($template);

        return view('backend.emails.edit', [
            ...$this->row($template),
            'words' => $words,
            'preview' => $this->templates->compose($words, $this->samples->for($template)),
            'settings' => $settings,
            'testTo' => $request->user()->email,
        ]);
    }

    public function update(EmailWordsRequest $request, EmailTemplate $template): RedirectResponse|JsonResponse
    {
        $this->templates->save($template, $request->words(), $request->user());

        return $this->saved($request, $template, "“{$template->label()}” saved. The next email uses the new words.");
    }

    public function reset(Request $request, EmailTemplate $template): RedirectResponse|JsonResponse
    {
        $this->templates->reset($template, $request->user());

        return $this->saved($request, $template, "“{$template->label()}” has its default words again.");
    }

    public function enable(Request $request, EmailTemplate $template): RedirectResponse|JsonResponse
    {
        $request->validate(['enabled' => ['required', 'boolean']]);
        $enabled = $request->boolean('enabled');
        if (! $enabled && ! $template->canBeDisabled()) {
            throw ValidationException::withMessages(['enabled' => 'This email can’t be switched off: without it people can’t get into their account.']);
        }
        $this->templates->setEnabled($template, $enabled, $request->user());
        $message = "“{$template->label()}” is ".($enabled ? 'on' : 'off, so it is not sent');

        return $request->expectsJson() ? response()->json(['message' => $message]) : redirect()->back(fallback: route('admin.emails.index'))->with('status', $message.'.');
    }

    /** The words on the page, saved or not, with sample data. */
    public function preview(EmailWordsRequest $request, EmailTemplate $template): JsonResponse
    {
        $email = $this->templates->compose($request->words(), $this->samples->for($template));

        return response()->json(['subject' => $email->subject, 'html' => $email->html]);
    }

    public function test(TestEmailRequest $request, EmailTemplate $template, TestEmails $tests): JsonResponse
    {
        return response()->json(['message' => $tests->send($request->validated('to'), $this->templates->compose($request->words(), $this->samples->for($template)))]);
    }

    /** admin-emails.js gets the words and what the page says about them; without JavaScript the page is loaded again. */
    private function saved(Request $request, EmailTemplate $template, string $message): RedirectResponse|JsonResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->route('admin.emails.edit', $template)->with('status', $message);
        }

        return response()->json([
            'message' => $message,
            'words' => (array) $this->templates->words($template),
            'state' => view('backend.emails.partials.words-state', $this->row($template))->render(),
            'changed' => $this->row($template)['changed'],
        ]);
    }

    /** @return array{template: EmailTemplate, enabled: bool, changed: bool, when: string|null, by: string|null} */
    private function row(EmailTemplate $template): array
    {
        $setting = $this->templates->setting($template);

        return [
            'template' => $template,
            'enabled' => $this->templates->enabled($template),
            'changed' => $setting?->hasOwnWords() ?? false,
            'when' => $setting?->email_template_updated_at->timezone(StoreSettings::timezone())->format('M j, Y, g:i A'),
            'by' => $setting?->user?->fullName(),
        ];
    }
}
