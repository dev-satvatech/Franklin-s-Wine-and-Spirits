<?php

namespace App\Http\Controllers\Backend;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\Admin\DoorDashFilters;
use App\Services\Admin\DoorDashListing;
use App\Services\DoorDash\DoorDashBooking;
use App\Services\DoorDash\DoorDashException;
use App\Services\DoorDash\DoorDashSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** The DoorDash page: booked deliveries and the log. Filters and pages are in the query string; the page's script asks the same address for JSON. */
class DoorDashController extends Controller
{
    public function __construct(private readonly DoorDashListing $listing, private readonly DoorDashSettings $settings) {}

    public function index(Request $request): View|JsonResponse
    {
        $filters = DoorDashFilters::fromQuery($request->query(), DoorDashFilters::deliveryStatuses(), $this->settings->environment());

        return $this->page($request, 'deliveries', $filters, $this->listing->deliveries($filters));
    }

    public function logs(Request $request): View|JsonResponse
    {
        $filters = DoorDashFilters::fromQuery($request->query(), DoorDashFilters::logStatuses(), $this->settings->environment());

        return $this->page($request, 'logs', $filters, $this->listing->logs($filters));
    }

    public function show(Delivery $delivery): View
    {
        $this->mustBeBooked($delivery);
        $delivery->load(['order.addresses', 'bookedBy']);

        return view('backend.doordash.show', [
            'd' => $this->listing->delivery($delivery),
            'address' => $delivery->order->shippingAddress(),
            'timeline' => $this->listing->timeline($delivery),
            'logs' => Gate::allows('doordash.logs') ? $this->listing->logsOf($delivery) : null,
        ]);
    }

    /** "Refresh status" */
    public function refresh(Delivery $delivery, DoorDashBooking $booking): RedirectResponse
    {
        $this->mustBeBooked($delivery);
        $back = redirect()->route('admin.doordash.show', $delivery);
        try {
            return $back->with('status', 'DoorDash status: '.$booking->refresh($delivery)->delivery_status->label().'.');
        } catch (DoorDashException $e) {
            return $back->withErrors(['doordash' => $e->getMessage()]);
        }
    }

    private function page(Request $request, string $tab, DoorDashFilters $filters, mixed $rows): View|JsonResponse
    {
        return $request->wantsJson()
            ? response()->json(['list' => view("backend.doordash.partials.{$tab}", ['rows' => $rows, 'filters' => $filters])->render()])
            : view('backend.doordash.index', ['tab' => $tab, 'filters' => $filters, 'rows' => $rows]);
    }

    private function mustBeBooked(Delivery $delivery): void
    {
        abort_if($delivery->delivery_environment === null || $delivery->delivery_status === DeliveryStatus::Quoted, 404);
    }
}
