<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Notifications\NotificationTypeRequest;
use App\Services\Notifications\NotificationTypes;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/** Which order and booking events notify staff, and whom (notifications.types). Each card is saved by admin-settings.js. */
class NotificationTypeController extends Controller
{
    public function __construct(private readonly NotificationTypes $types) {}

    public function index(): View
    {
        return view('backend.notification-types.index', ['groups' => $this->types->all(), 'roles' => $this->types->roles(), 'staff' => $this->types->staff()]);
    }

    public function update(NotificationTypeRequest $request, string $type): RedirectResponse|JsonResponse
    {
        $event = NotificationTypes::find($type) ?? abort(404);
        $this->types->save($event, $request->boolean('enabled'), $request->validated('roles', []), $request->validated('users', []));
        $message = "{$event->label()} saved.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->route('admin.notification-types.index')->with('status', $message);
    }
}
