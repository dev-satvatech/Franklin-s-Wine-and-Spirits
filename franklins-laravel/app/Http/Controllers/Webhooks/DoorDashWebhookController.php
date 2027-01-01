<?php

namespace App\Http\Controllers\Webhooks;

use App\Enums\DoorDashEnvironment;
use App\Http\Controllers\Controller;
use App\Services\DoorDash\DoorDashWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** DoorDash reports what happened with a delivery. Also while it is switched off: a driver who is on the way still arrives. */
class DoorDashWebhookController extends Controller
{
    public function __invoke(Request $request, string $environment, DoorDashWebhook $webhook): Response
    {
        $environment = DoorDashEnvironment::tryFrom($environment) ?? abort(404);
        abort_unless($webhook->isGenuine($request, $environment), 401);
        $webhook->receive($environment, $request->json()->all());

        return response('', 200);
    }
}
