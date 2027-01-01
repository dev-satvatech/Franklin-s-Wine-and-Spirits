<?php

namespace App\Http\Controllers\Backend;

use App\Enums\DoorDashEnvironment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Settings\UpdateDoorDashRequest;
use App\Services\DoorDash\DoorDashClient;
use App\Services\DoorDash\DoorDashException;
use App\Services\DoorDash\DoorDashSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** The DoorDash card on the Integrations page. Sent in the background by admin-settings.js; without JavaScript normal forms with a redirect. */
class DoorDashSettingsController extends Controller
{
    public function __construct(private readonly DoorDashSettings $settings) {}

    public function update(UpdateDoorDashRequest $request): RedirectResponse|JsonResponse
    {
        $this->settings->save($request->boolean('enabled'), $request->environment(), $request->credentials());

        return $this->done($request, 'DoorDash is '.($this->settings->enabled() ? 'on' : 'off').' and set to '.$this->settings->environment()->label().'.');
    }

    /** Books nothing. */
    public function test(Request $request, DoorDashEnvironment $environment, DoorDashClient $client): RedirectResponse|JsonResponse
    {
        try {
            $client->test($environment);
        } catch (DoorDashException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : redirect()->route('admin.storeback.integrations')->withErrors(['doordash' => $e->getMessage()]);
        }

        return $this->done($request, "The DoorDash {$environment->label()} credentials work.");
    }

    public function renewWebhookSecret(Request $request, DoorDashEnvironment $environment): RedirectResponse|JsonResponse
    {
        $this->settings->renewWebhookSecret($environment);

        return $this->done($request, "There is a new {$environment->label()} webhook secret. Copy it to the DoorDash portal.");
    }

    private function done(Request $request, string $message): RedirectResponse|JsonResponse
    {
        Log::info("Settings, doordash: {$message}", ['staff' => $request->user()->getKey()]);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'html' => view('backend.settings.partials.doordash', ['doordash' => $this->settings])->render()])
            : redirect()->route('admin.storeback.integrations')->with('status', $message);
    }
}
