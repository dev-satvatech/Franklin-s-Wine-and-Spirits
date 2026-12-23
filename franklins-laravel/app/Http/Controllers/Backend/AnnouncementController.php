<?php

namespace App\Http\Controllers\Backend;

use App\Enums\AnnouncementDisplay;
use App\Enums\AnnouncementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Notifications\AnnouncementRequest;
use App\Models\StaffAnnouncement;
use App\Services\Notifications\StaffAnnouncements;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admins write and manage the announcements to staff (the "manage-notifications" gate on the routes). */
class AnnouncementController extends Controller
{
    public function __construct(private readonly StaffAnnouncements $announcements) {}

    public function index(Request $request): View|JsonResponse
    {
        $data = ['announcements' => $this->announcements->managed()];

        return $request->wantsJson()
            ? response()->json(['list' => view('backend.announcements.partials.list', $data)->render()])
            : view('backend.announcements.index', $data);
    }

    public function create(): View
    {
        return $this->form(new StaffAnnouncement([
            'staff_announcement_type' => AnnouncementType::Info,
            'staff_announcement_display' => AnnouncementDisplay::Once,
        ]));
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $this->announcements->create($request->fields(), $request->user());

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement posted.');
    }

    public function edit(StaffAnnouncement $announcement): View
    {
        return $this->form($announcement);
    }

    public function update(AnnouncementRequest $request, StaffAnnouncement $announcement): RedirectResponse
    {
        $announcement->update($request->fields());

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement saved.');
    }

    public function resolve(Request $request, StaffAnnouncement $announcement): RedirectResponse|JsonResponse
    {
        $this->announcements->resolve($announcement, $request->user());

        return $this->done($request, 'Announcement resolved. It is no longer shown to anyone.');
    }

    public function reopen(Request $request, StaffAnnouncement $announcement): RedirectResponse|JsonResponse
    {
        $this->announcements->reopen($announcement);

        return $this->done($request, 'Announcement reopened.');
    }

    public function destroy(Request $request, StaffAnnouncement $announcement): RedirectResponse|JsonResponse
    {
        $announcement->delete();

        return $this->done($request, 'Announcement deleted.');
    }

    private function form(StaffAnnouncement $announcement): View
    {
        return view('backend.announcements.form', ['announcement' => $announcement]);
    }

    private function done(Request $request, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->route('admin.announcements.index')->with('status', $message);
    }
}
