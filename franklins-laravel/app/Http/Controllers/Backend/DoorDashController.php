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
use App\Services\Settings\StoreSettings;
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

        return view('backend.doordash.show', $this->content($delivery));
    }

    /** @return array<string, mixed> */
    private function content(Delivery $delivery): array
    {
        $delivery->load(['order.addresses', 'bookedBy']);

        return [
            'd' => $this->listing->delivery($delivery),
            'address' => $delivery->order->shippingAddress(),
            'timeline' => $this->listing->timeline($delivery),
            'logs' => Gate::allows('doordash.logs') ? $this->listing->logsOf($delivery) : null,
        ];
    }

    /** "Refresh status" */
    public function refresh(Request $request, Delivery $delivery, DoorDashBooking $booking): RedirectResponse|JsonResponse
    {
        $this->mustBeBooked($delivery);
        $back = redirect()->route('admin.doordash.show', $delivery);
        try {
            $message = 'DoorDash status: '.$booking->refresh($delivery)->delivery_status->label().'.';
        } catch (DoorDashException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : $back->withErrors(['doordash' => $e->getMessage()]);
        }

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'html' => view('backend.doordash.partials.delivery', $this->content($delivery->refresh()))->render()])
            : $back->with('status', $message);
    }

    private function page(Request $request, string $tab, DoorDashFilters $filters, mixed $rows): View|JsonResponse
    {
        $data = ['tab' => $tab, 'filters' => $filters, 'rows' => $rows];

        return $request->wantsJson()
            ? response()->json([
                'switch' => view('backend.doordash.partials.switch', $data)->render(),
                'list' => view("backend.doordash.partials.{$tab}", $data)->render(),
                'updated' => 'Updated '.now(StoreSettings::timezone())->format('g:i A'),
            ])
            : view('backend.doordash.index', $data);
    }

    private function mustBeBooked(Delivery $delivery): void
    {
        abort_if($delivery->delivery_environment === null || $delivery->delivery_status === DeliveryStatus::Quoted, 404);
    }
}
