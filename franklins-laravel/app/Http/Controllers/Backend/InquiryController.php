<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Inquiries\ChangeStatusRequest;
use App\Http\Requests\Backend\Inquiries\StoreNoteRequest;
use App\Models\Contracts\Inquiry;
use App\Services\Admin\InquiryDetails;
use App\Services\Admin\InquiryFilters;
use App\Services\Admin\InquiryListing;
use App\Services\Inquiries\InquiryNotes;
use App\Services\Inquiries\InquiryWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * What the pages of event enquiries and delivery claims share. admin-inquiries.js sends the filters and admin-inquiry.js the
 * buttons in the background; without JavaScript they are normal forms.
 */
abstract class InquiryController extends Controller
{
    public function __construct(
        private readonly InquiryDetails $details,
        private readonly InquiryWorkflow $workflow,
        private readonly InquiryNotes $notes,
    ) {}

    /** Search, filters and pages are all in the query string. The page's script asks the same address for JSON. */
    protected function list(Request $request, InquiryListing $listing, string $view): View|JsonResponse
    {
        $filters = InquiryFilters::fromQuery($request->query(), $listing);
        $rows = $listing->paginate($filters);

        return $request->wantsJson()
            ? response()->json(['list' => view($view.'-list', ['rows' => $rows])->render()])
            : view($view, ['listing' => $listing, 'filters' => $filters, 'rows' => $rows]);
    }

    /** @param  array<string, mixed>  $data */
    protected function page(Inquiry $inquiry, array $data = []): View
    {
        return view('backend.inquiries.show', ['i' => $this->details->for($inquiry)] + $data);
    }

    protected function changeStatus(ChangeStatusRequest $request, Inquiry $inquiry): RedirectResponse|JsonResponse
    {
        $status = $request->status();
        $before = $inquiry->status();
        $changed = $this->workflow->changeStatus($inquiry, $status, $request->user(), $request->validated('reason'));

        return $this->done($request, $inquiry, match (true) {
            ! $changed => "{$inquiry->title()} is already ".mb_strtolower($status->label()),
            $before === $status => 'Reason saved',
            default => "{$inquiry->title()} is now ".mb_strtolower($status->label()),
        }, ['head', 'outcome', 'history']);
    }

    protected function addNote(StoreNoteRequest $request, Inquiry $inquiry): RedirectResponse|JsonResponse
    {
        $note = $this->notes->addFromStaff($inquiry, $request->user(), $request->validated('note'));

        if (! $request->boolean('email_customer')) {
            return $this->done($request, $inquiry, 'Note added', ['notes', 'history']);
        }

        return $this->notes->emailCustomer($note, $request->user())
            ? $this->done($request, $inquiry, 'Note added and emailed to '.$inquiry->customerEmail(), ['notes', 'history'])
            : $this->done($request, $inquiry, 'Note added, but the email could not be sent', ['notes', 'history'], failed: true);
    }

    protected function emailNote(Request $request, Inquiry $inquiry, int $note): RedirectResponse|JsonResponse
    {
        // Through the inquiry, so a note of another one is a 404.
        $sent = $this->notes->emailCustomer($inquiry->notes()->findOrFail($note), $request->user());

        return $this->done($request, $inquiry, $sent ? 'Note emailed to '.$inquiry->customerEmail() : 'The email could not be sent', ['notes', 'history'], failed: ! $sent);
    }

    protected function delete(Request $request, Inquiry $inquiry, string $index): RedirectResponse
    {
        $this->workflow->delete($inquiry, $request->user());

        return redirect()->route($index)->with('status', $inquiry->title().' was deleted.');
    }

    /** @param  list<string>  $parts  the parts of the page that changed (backend/inquiries/partials) */
    protected function done(Request $request, Inquiry $inquiry, string $message, array $parts, bool $failed = false): RedirectResponse|JsonResponse
    {
        if (! $request->expectsJson()) {
            $back = redirect()->back();

            return $failed ? $back->withErrors($message) : $back->with('status', $message.'.');
        }

        $data = ['i' => $this->details->for($inquiry)];

        return response()->json([
            'message' => $message,
            'failed' => $failed,
            'parts' => array_combine($parts, array_map(fn (string $part) => view('backend.inquiries.partials.'.$part, $data)->render(), $parts)),
        ]);
    }
}
