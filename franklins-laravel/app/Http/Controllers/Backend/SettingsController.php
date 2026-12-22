<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Settings\UpdateCacheRequest;
use App\Http\Requests\Backend\Settings\UpdateOptionsRequest;
use App\Services\Settings\CacheSettings;
use App\Services\Settings\CacheSettingsException;
use App\Services\Settings\OptionForm;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * The Settings page and the Hours & delivery page, for admins only (the "manage-settings" gate on the routes). admin-settings.js sends the forms in
 * the background and gets JSON back; without JavaScript they are normal forms with a redirect.
 */
class SettingsController extends Controller
{
    public function __construct(
        private readonly OptionForm $form,
        private readonly CacheSettings $cache,
    ) {}

    public function index(): View
    {
        return view('backend.settings.index', ['groups' => $this->form->groups()->except(OptionForm::HOURS), 'cache' => $this->cache]);
    }

    public function hours(): View
    {
        return view('backend.settings.hours', ['groups' => $this->form->groups()->only(OptionForm::HOURS)]);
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

    private function run(Request $request, string $message, Closure $action): RedirectResponse|JsonResponse
    {
        $page = redirect()->route('admin.settings.index');

        try {
            $action();
        } catch (CacheSettingsException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : $page->withErrors(['cache' => $e->getMessage()]);
        }
        Log::info($message, ['staff' => $request->user()->getKey()]);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'html' => view('backend.settings.partials.cache', ['cache' => $this->cache])->render()])
            : $page->with('status', $message);
    }
}
