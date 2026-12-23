<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Inquiries\BulkDeleteRequest;
use App\Http\Requests\Backend\Inquiries\BulkStatusRequest;
use App\Http\Requests\Backend\Inquiries\ChangeStatusRequest;
use App\Http\Requests\Backend\Inquiries\NotifyAdminRequest;
use App\Http\Requests\Backend\Inquiries\StoreNoteRequest;
use App\Models\DeliveryClaim;
use App\Services\Admin\DeliveryClaimListing;
use App\Services\Inquiries\ClaimStaffRequests;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Delivery & Shipping Claims: what customers sent with the form on /delivery-shipping-claims. */
class DeliveryClaimController extends InquiryController
{
    private const LIST = 'backend.inquiries.claims'; // the page; "-list" is its table

    public function index(Request $request, DeliveryClaimListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, self::LIST);
    }

    public function bulkStatus(BulkStatusRequest $request, DeliveryClaimListing $listing): JsonResponse
    {
        return $this->changeStatuses($request, DeliveryClaim::class, $listing, self::LIST);
    }

    public function bulkDestroy(BulkDeleteRequest $request, DeliveryClaimListing $listing): JsonResponse
    {
        return $this->deleteSelected($request, DeliveryClaim::class, $listing, self::LIST);
    }

    public function show(Request $request, DeliveryClaim $claim, ClaimStaffRequests $requests): View
    {
        return $this->page($claim, ['admins' => $requests->admins($request->user())]);
    }

    public function status(ChangeStatusRequest $request, DeliveryClaim $claim): RedirectResponse|JsonResponse
    {
        return $this->changeStatus($request, $claim);
    }

    public function storeNote(StoreNoteRequest $request, DeliveryClaim $claim): RedirectResponse|JsonResponse
    {
        return $this->addNote($request, $claim);
    }

    public function sendNote(Request $request, DeliveryClaim $claim, int $note): RedirectResponse|JsonResponse
    {
        return $this->emailNote($request, $claim, $note);
    }

    public function notify(NotifyAdminRequest $request, DeliveryClaim $claim, ClaimStaffRequests $requests): RedirectResponse|JsonResponse
    {
        $admins = $request->admins();
        $requests->send($claim, $request->user(), $admins, $request->validated('message'));

        return $this->done($request, $claim, $admins->map->fullName()->join(', ', ' and ').' notified', ['history']);
    }

    public function destroy(Request $request, DeliveryClaim $claim): RedirectResponse
    {
        return $this->delete($request, $claim, 'admin.delivery-claims.index');
    }
}
