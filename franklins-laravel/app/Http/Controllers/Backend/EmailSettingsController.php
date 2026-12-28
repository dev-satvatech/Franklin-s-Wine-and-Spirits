<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Emails\UpdateMailServerRequest;
use App\Http\Requests\Backend\Emails\UpdateSenderRequest;
use App\Http\Requests\Backend\Emails\UpdateStoreEmailsRequest;
use App\Services\Emails\EmailTemplates;
use App\Services\Emails\EmailValues;
use App\Services\Emails\EmailWords;
use App\Services\Emails\MailSettings;
use App\Services\Emails\TestEmails;
use App\Services\Settings\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * The Email settings tab: the sender, the mail server, who gets the store's emails, and a test (storeback.email-settings).
 * admin-emails.js sends the forms in the background and gets JSON back; without JavaScript they are normal forms with a redirect.
 */
class EmailSettingsController extends Controller
{
    public function __construct(private readonly MailSettings $settings) {}

    public function edit(Request $request, StoreSettings $store): View
    {
        return view('backend.emails.settings', [
            'settings' => $this->settings,
            'env' => $this->settings->envSender(),
            'store' => $store,
            'testTo' => $request->user()->email,
        ]);
    }

    public function updateSender(UpdateSenderRequest $request): RedirectResponse|JsonResponse
    {
        $this->settings->saveSender($request->validated('from_name'), $request->validated('from_address'), $request->validated('reply_to'));
        Log::info('Email sender changed', ['staff' => $request->user()->getKey()]);

        return $this->back($request, 'Sender saved.');
    }

    public function updateStoreEmails(UpdateStoreEmailsRequest $request, StoreSettings $store): RedirectResponse|JsonResponse
    {
        $store->saveEmails($request->validated('order_email'), $request->validated('events_email'));
        Log::info('Store email addresses changed', ['staff' => $request->user()->getKey()]);

        return $this->back($request, 'Emails to the store saved.');
    }

    /** Signs in to the mail server first: details that don't work would stop every email. */
    public function updateServer(UpdateMailServerRequest $request): RedirectResponse|JsonResponse
    {
        $server = $request->mailServer();
        if ($server !== null && ($problem = $this->settings->check($server))) {
            throw ValidationException::withMessages(['host' => $problem.' Nothing was saved.']);
        }
        $this->settings->saveServer($server);
        Log::info('Mail server changed', ['own' => $server !== null, 'host' => $server['host'] ?? null, 'staff' => $request->user()->getKey()]);

        return $this->back($request, $server === null ? 'Emails use the mail server from the .env file.' : 'Mail server saved. Signing in to it worked. Send a test email to be sure.');
    }

    public function test(Request $request, EmailTemplates $templates, TestEmails $tests): RedirectResponse|JsonResponse
    {
        $to = $request->validate(['to' => ['required', 'string', 'email', 'max:255']], ['to.*' => 'Enter a valid email address.'])['to'];
        $email = $templates->compose(new EmailWords(
            'Email settings of {{store_name}}',
            'Your email settings work',
            '<p>This test was sent from the Admin Panel of {{store_name}}. If you can read it, the website can send emails.</p>',
        ), new EmailValues([], []));

        return $this->back($request, $tests->send($to, $email).'.');
    }

    /** The JSON also has what the page shows about the mail server, never its password. */
    private function back(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            $server = $this->settings->server();

            return response()->json([
                'message' => $message,
                'notice' => trim(view('backend.emails.partials.log-notice', ['settings' => $this->settings])->render()),
                'server' => ['ready' => $this->settings->sendsForReal(), 'saved' => $server['host'] !== '', 'password' => $server['password'] !== ''],
            ]);
        }

        return redirect()->route('admin.emails.settings.edit')->with('status', $message);
    }
}
