<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\DeliveryClaim;
use App\Models\EventEnquiry;
use App\Models\StoreEvent;
use App\Services\Notifications\StaffAnnouncements;
use App\Services\Notifications\StaffInbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A staff member's own notifications: orders, inquiries (claims included) and event bookings, and the history of announcements. admin-notifications.js sends the
 * buttons in the background and then asks the same address for JSON, to draw the list again.
 */
class NotificationController extends Controller
{
    public const TABS = ['orders' => 'Orders, inquiries and bookings', 'announcements' => 'Announcements'];

    public function __construct(
        private readonly StaffInbox $inbox,
        private readonly StaffAnnouncements $announcements,
    ) {}

    /** ?tab=announcements, ?unread=1 (not for announcements) */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'announcements' ? 'announcements' : 'orders';
        $data = ['tab' => $tab, 'user' => $user, 'unread' => $this->inbox->unread($user)] + ($tab === 'announcements'
            ? ['announcements' => $this->announcements->history($user)]
            : ['notifications' => $this->inbox->paginate($user, $request->boolean('unread')), 'unreadOnly' => $request->boolean('unread')]);

        return $request->wantsJson()
            ? response()->json(['list' => view('backend.notifications.partials.list', $data)->render(), 'unread' => $data['unread']])
            : view('backend.notifications.index', $data);
    }

    /** The link of a notification: marks it as read and goes to the order, the inquiry or the event. */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $found = $this->inbox->find($request->user(), $notification);
        $found->markAsRead();

        if ($claim = $found->data['delivery_claim_id'] ?? null) {
            return DeliveryClaim::whereKey($claim)->exists()
                ? redirect()->route('admin.delivery-claims.show', $claim)
                : redirect()->route('admin.notifications.index')->with('status', "Claim #{$claim} was deleted.");
        }
        if ($inquiry = $found->data['event_enquiry_id'] ?? null) {
            return EventEnquiry::whereKey($inquiry)->exists()
                ? redirect()->route('admin.event-inquiries.show', $inquiry)
                : redirect()->route('admin.notifications.index')->with('status', "Inquiry #{$inquiry} was deleted.");
        }
        if ($event = $found->data['store_event_id'] ?? null) {
            return StoreEvent::whereKey($event)->exists()
                ? redirect()->to(route('admin.events.show', $event).'#guests')
                : redirect()->route('admin.notifications.index')->with('status', 'That event was deleted.');
        }

        return redirect()->route('admin.orders.show', $found->data['order_number']);
    }

    public function read(Request $request, string $notification): RedirectResponse|JsonResponse
    {
        $this->inbox->find($request->user(), $notification)->markAsRead();

        return $this->done($request, 'Marked as read.');
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        $this->inbox->markAllRead($request->user());

        return $this->done($request, 'All notifications are marked as read.');
    }

    private function done(Request $request, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->back(fallback: route('admin.notifications.index'))->with('status', $message);
    }
}
