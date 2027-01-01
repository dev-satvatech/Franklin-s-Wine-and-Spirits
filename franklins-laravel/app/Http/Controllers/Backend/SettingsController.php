<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Settings\UpdateCacheRequest;
use App\Http\Requests\Backend\Settings\UpdateLogCleanupRequest;
use App\Http\Requests\Backend\Settings\UpdateOptionsRequest;
use App\Http\Requests\Backend\Settings\UpdateSmsProviderRequest;
use App\Http\Requests\Backend\Settings\UpdateTrackingRequest;
use App\Services\DoorDash\DoorDashSettings;
use App\Services\Media\MediaLibrary;
use App\Services\Media\SiteImages;
use App\Services\Settings\CacheSettings;
use App\Services\Settings\CacheSettingsException;
use App\Services\Settings\LogCleanup;
use App\Services\Settings\OptionForm;
use App\Services\Settings\TrackingCodes;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsSettings;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The Settings and Hours & delivery pages, and Storeback's Setting and Integrations pages, each with a
 * permission of its own on the routes. admin-settings.js sends the forms in the background and gets JSON back; without JavaScript they are
 * normal forms with a redirect.
 */
class SettingsController extends Controller
{
    public function __construct(
        private readonly OptionForm $form,
        private readonly CacheSettings $cache,
        private readonly LogCleanup $logs,
        private readonly MediaLibrary $media,
        private readonly SmsSettings $sms,
        private readonly TrackingCodes $tracking,
    ) {}

    public function index(): View
    {
        return view('backend.settings.index', [
            'groups' => $this->form->groups()->except([OptionForm::HOURS, ...OptionForm::STOREBACK]),
            'site' => SiteImages::owner(),
            'tracking' => $this->tracking,
        ]);
    }

    public function hours(): View
    {
        return view('backend.settings.hours', ['groups' => $this->form->groups()->only(OptionForm::HOURS)]);
    }

    public function storeback(): View
    {
        return view('backend.storeback.settings', [
            'groups' => $this->form->groups()->only(OptionForm::STOREBACK),
            'cache' => $this->cache, 'logs' => $this->logs, 'media' => $this->media,
        ]);
    }

    public function integrations(DoorDashSettings $doordash): View
    {
        return view('backend.storeback.integrations', ['sms' => $this->sms, 'doordash' => $doordash]);
    }

    public function updateOptions(UpdateOptionsRequest $request): RedirectResponse|JsonResponse
    {
        $changed = $this->form->save($request->fields(), $request->validated('options'), $request->user());
        $message = $changed > 0 ? 'Settings saved.' : 'Nothing was changed.';

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->back(fallback: route('admin.settings.index'))->with('status', $message);
    }

    public function updateCache(UpdateCacheRequest $request): RedirectResponse|JsonResponse
    {
        if (! $request->has('enabled')) {
            return $this->run($request, 'Cache time saved. The cache was cleared.', fn () => $this->cache->setDuration($request->integer('duration')));
        }

        return $request->boolean('enabled')
            ? $this->run($request, 'Caching is on.', fn () => $this->cache->enable())
            : $this->run($request, 'Caching is off.', fn () => $this->cache->disable());
    }

    public function flushCache(Request $request): RedirectResponse|JsonResponse
    {
        return $this->run($request, 'The cache was cleared.', fn () => $this->cache->flush());
    }

    public function updateLogs(UpdateLogCleanupRequest $request): RedirectResponse|JsonResponse
    {
        $this->logs->save($request->validated('frequency'), $request->validated('time'), (int) $request->validated('days'));

        return $this->done($request, 'Log cleanup saved.', 'logs');
    }

    /** Asks the provider first whether the details work. When it can't be reached they are saved all the same. */
    public function updateSms(UpdateSmsProviderRequest $request, SmsGateway $gateway): RedirectResponse|JsonResponse
    {
        $name = $request->provider();
        $message = $name === '' ? 'SMS sending is off.' : $this->sms->label($name).' is set up.';
        if ($name !== '') {
            try {
                if ($problem = $gateway->make($name)->check($request->values())) {
                    throw ValidationException::withMessages(['provider' => $problem]);
                }
            } catch (SmsException $e) {
                $message = "Saved, but not checked: {$e->getMessage()}.";
            }
        }
        $this->sms->save($name, $request->values());

        return $this->done($request, $message, 'sms');
    }

    public function updateTracking(UpdateTrackingRequest $request): RedirectResponse|JsonResponse
    {
        $changed = $this->tracking->save($request->codes());

        return $this->done($request, $changed === [] ? 'Nothing was changed.' : 'Scripts saved.', 'tracking', ['options' => $changed]);
    }

    /** Every login log. The line in the Laravel log stays, so it is known who did it. */
    public function flushLogs(Request $request): RedirectResponse|JsonResponse
    {
        $count = $this->logs->flush();

        return $this->done($request, number_format($count).' '.Str::plural('log', $count).' deleted.', 'logs');
    }

    /** Brings existing images up to the media settings, a few seconds at a time: the page's script asks again until none are left. */
    public function updateMedia(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate(['after' => ['nullable', 'integer', 'min:0']]);
        $result = $this->media->update($request->integer('after'));
        if ($request->expectsJson()) {
            return response()->json($result + ($result['left'] > 0 ? [] : ['html' => view('backend.settings.partials.media', ['media' => $this->media])->render()]));
        }

        return redirect()->route('admin.storeback.settings', $result['left'] > 0 ? ['media_after' => $result['after']] : [])
            ->with('status', $result['left'] > 0 ? "{$result['updated']} images updated, {$result['left']} left. Press the button again to continue." : 'All images are up to date.');
    }

    private function run(Request $request, string $message, Closure $action): RedirectResponse|JsonResponse
    {
        try {
            $action();
        } catch (CacheSettingsException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : redirect()->route('admin.storeback.settings')->withErrors(['cache' => $e->getMessage()]);
        }

        return $this->done($request, $message, 'cache');
    }

    /** $card: "cache", "logs", "sms" or "tracking", drawn again for the page's script. */
    private function done(Request $request, string $message, string $card, array $details = []): RedirectResponse|JsonResponse
    {
        Log::info("Settings, {$card}: {$message}", ['staff' => $request->user()->getKey(), ...$details]);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'html' => view("backend.settings.partials.{$card}", [$card => $this->{$card}])->render()])
            : redirect()->route(match ($card) {
                'sms' => 'admin.storeback.integrations',
                'tracking' => 'admin.settings.index',
                default => 'admin.storeback.settings',
            })->with('status', $message);
    }
}
