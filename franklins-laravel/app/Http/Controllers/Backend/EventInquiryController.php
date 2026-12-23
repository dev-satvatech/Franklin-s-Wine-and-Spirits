<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Inquiries\BulkDeleteRequest;
use App\Http\Requests\Backend\Inquiries\BulkStatusRequest;
use App\Http\Requests\Backend\Inquiries\ChangeStatusRequest;
use App\Http\Requests\Backend\Inquiries\StoreNoteRequest;
use App\Models\EventEnquiry;
use App\Services\Admin\EventEnquiryListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Weddings & Parties Inquiries: what customers sent with the form on /weddings-and-parties. */
class EventInquiryController extends InquiryController
{
    private const LIST = 'backend.inquiries.events'; // the page; "-list" is its table

    public function index(Request $request, EventEnquiryListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, self::LIST);
    }

    public function bulkStatus(BulkStatusRequest $request, EventEnquiryListing $listing): JsonResponse
    {
        return $this->changeStatuses($request, EventEnquiry::class, $listing, self::LIST);
    }

    public function bulkDestroy(BulkDeleteRequest $request, EventEnquiryListing $listing): JsonResponse
    {
        return $this->deleteSelected($request, EventEnquiry::class, $listing, self::LIST);
    }

    public function show(EventEnquiry $enquiry): View
    {
        return $this->page($enquiry);
    }

    public function status(ChangeStatusRequest $request, EventEnquiry $enquiry): RedirectResponse|JsonResponse
    {
        return $this->changeStatus($request, $enquiry);
    }

    public function storeNote(StoreNoteRequest $request, EventEnquiry $enquiry): RedirectResponse|JsonResponse
    {
        return $this->addNote($request, $enquiry);
    }

    public function sendNote(Request $request, EventEnquiry $enquiry, int $note): RedirectResponse|JsonResponse
    {
        return $this->emailNote($request, $enquiry, $note);
    }

    public function destroy(Request $request, EventEnquiry $enquiry): RedirectResponse
    {
        return $this->delete($request, $enquiry, 'admin.event-inquiries.index');
    }
}
