<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Notifications\SiteNotificationRequest;
use App\Models\SiteNotification;
use App\Services\Notifications\SiteNotifications;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admins manage what the website's /notifications page shows (the "manage-notifications" gate on the routes). */
class SiteNotificationController extends Controller
{
    public function __construct(private readonly SiteNotifications $notifications) {}

    public function index(Request $request): View|JsonResponse
    {
        $data = ['notifications' => $this->notifications->managed()];

        return $request->wantsJson()
            ? response()->json(['list' => view('backend.site-notifications.partials.list', $data)->render()])
            : view('backend.site-notifications.index', $data);
    }

    public function create(): View
    {
        return view('backend.site-notifications.form', ['notification' => new SiteNotification]);
    }

    public function store(SiteNotificationRequest $request): RedirectResponse
    {
        return $this->save($request, new SiteNotification);
    }

    public function edit(SiteNotification $notification): View
    {
        return view('backend.site-notifications.form', ['notification' => $notification]);
    }

    public function update(SiteNotificationRequest $request, SiteNotification $notification): RedirectResponse
    {
        return $this->save($request, $notification);
    }

    public function publish(Request $request, SiteNotification $notification): RedirectResponse|JsonResponse
    {
        $this->notifications->setPublished($notification, true);

        return $this->done($request, 'Published on the website.');
    }

    public function hide(Request $request, SiteNotification $notification): RedirectResponse|JsonResponse
    {
        $this->notifications->setPublished($notification, false);

        return $this->done($request, 'Hidden from the website.');
    }

    /** The image goes with it. */
    public function destroy(Request $request, SiteNotification $notification): RedirectResponse|JsonResponse
    {
        $notification->delete();

        return $this->done($request, 'Notification deleted.');
    }

    private function save(SiteNotificationRequest $request, SiteNotification $notification): RedirectResponse
    {
        $this->notifications->save($notification, $request->fields(), $request->boolean('published'), $request->file('image'), $request->boolean('remove_image'));

        return redirect()->route('admin.site-notifications.index')->with('status', 'Notification saved.');
    }

    private function done(Request $request, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->route('admin.site-notifications.index')->with('status', $message);
    }
}
