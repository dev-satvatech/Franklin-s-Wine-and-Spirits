<?php

namespace App\Http\Controllers\Backend;

use App\Enums\EmailTemplate;
use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Inquiries\BulkDeleteRequest;
use App\Http\Requests\Backend\Inquiries\BulkStatusRequest;
use App\Http\Requests\Backend\Inquiries\ChangeStatusRequest;
use App\Http\Requests\Backend\Inquiries\StoreNoteRequest;
use App\Models\Contracts\Inquiry;
use App\Models\DeliveryClaim;
use App\Models\EventEnquiry;
use App\Services\Admin\InquiryDetails;
use App\Services\Admin\InquiryFilters;
use App\Services\Admin\InquiryListing;
use App\Services\Emails\EmailResult;
use App\Services\Emails\EmailTemplates;
use App\Services\Inquiries\InquiryNotes;
use App\Services\Inquiries\InquiryWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * What the pages of event enquiries and delivery claims share. admin-inquiries.js sends the filters and bulk actions, and admin-inquiry.js the
 * buttons in the background; without JavaScript they are normal forms, except the bulk actions, which need it.
 */
abstract class InquiryController extends Controller
{
    public function __construct(
        private readonly InquiryDetails $details,
        private readonly InquiryWorkflow $workflow,
        private readonly InquiryNotes $notes,
        private readonly EmailTemplates $templates,
    ) {}

    /** Resolving or rejecting a claim emails the customer, unless that email is switched off. */
    private function emailsDecision(InquiryStatus $status): bool
    {
        $template = EmailTemplate::forClaimStatus($status);

        return $template !== null && $this->templates->enabled($template);
    }

    /**
     * Search, filters, order and pages are all in the query string. The page's scripts ask the same address for JSON: the
     * list to draw again, with ?suggest=1 the search suggestions, or with ?ids=1 the numbers of everything found.
     */
    protected function list(Request $request, InquiryListing $listing, string $view): View|JsonResponse
    {
        $filters = InquiryFilters::fromQuery($request->query(), $listing);

        return match (true) {
            ! $request->wantsJson() => view($view, ['listing' => $listing, 'filters' => $filters, 'rows' => $listing->paginate($filters)]),
            $request->boolean('suggest') => response()->json(['html' => view('backend.inquiries.partials.suggestions', [
                'rows' => $listing->suggestions($filters),
                'search' => $filters->search,
                'all' => $request->fullUrlWithoutQuery(['suggest']),
            ])->render()]),
            $request->boolean('ids') => response()->json(['ids' => $listing->ids($filters)]),
            default => response()->json(['list' => $this->rows($request, $listing, $view)]),
        };
    }

    /**
     * The ticked rows of a list. The list's own query string comes along in the address, so the answer holds the same list
     * after the change.
     *
     * @param  class-string<EventEnquiry|DeliveryClaim>  $model
     */
    protected function changeStatuses(BulkStatusRequest $request, string $model, InquiryListing $listing, string $view): JsonResponse
    {
        $status = $request->status();
        $label = mb_strtolower($status->label());
        ['changed' => $inquiries, 'same' => $same, 'missing' => $missing] = $this->workflow->changeStatusOfMany(
            $model, $request->ids(), $status, $request->user(), $request->validated('reason'),
        );
        $noun = $listing->noun();
        $changed = $inquiries->count();
        $decision = $model === DeliveryClaim::class && $status->needsReason();
        $emails = $decision && $this->emailsDecision($status) ? $this->notes->emailDecisions($inquiries, $request->user()) : null;

        return response()->json([
            'message' => $changed > 0
                ? $changed.' '.Str::plural($noun, $changed).' '.($changed === 1 ? 'is' : 'are')." now {$label}"
                : 'No '.Str::plural($noun).' were changed',
            'failed' => $emails !== null && $emails < $changed,
            'details' => array_values(array_filter([
                match (true) {
                    $changed === 0 => null,
                    $emails === null => $decision ? 'The customers were not emailed, because this email is switched off' : null,
                    $emails === 0 => 'No customer emails could be sent',
                    $emails === $changed => $emails.' '.Str::plural('customer email', $emails).' sent',
                    default => "{$emails} of {$changed} customer emails sent, the rest could not be sent",
                },
                $same > 0 ? "{$same} already {$label}" : null,
                $missing > 0 ? "{$missing} not found, deleted by someone else" : null,
            ])),
            'list' => $this->rows($request, $listing, $view),
        ]);
    }

    /** @param  class-string<EventEnquiry|DeliveryClaim>  $model */
    protected function deleteSelected(BulkDeleteRequest $request, string $model, InquiryListing $listing, string $view): JsonResponse
    {
        $count = $this->workflow->deleteMany($model, $request->ids(), $request->user());
        $missing = count($request->ids()) - $count;

        return response()->json([
            'message' => $count.' '.Str::plural($listing->noun(), $count).' deleted',
            'details' => $missing > 0 ? [$missing.($missing === 1 ? ' was' : ' were').' already deleted'] : [],
            'list' => $this->rows($request, $listing, $view),
        ]);
    }

    private function rows(Request $request, InquiryListing $listing, string $view): string
    {
        return view($view.'-list', ['rows' => $listing->paginate(InquiryFilters::fromQuery($request->query(), $listing))])->render();
    }

    /** @param  array<string, mixed>  $data */
    protected function page(Inquiry $inquiry, array $data = []): View
    {
        return view('backend.inquiries.show', ['i' => $this->details->for($inquiry)] + $data);
    }

    protected function changeStatus(ChangeStatusRequest $request, Inquiry $inquiry): RedirectResponse|JsonResponse
    {
        $status = $request->status();
        $change = $this->workflow->changeStatus($inquiry, $status, $request->user(), $request->validated('reason'));

        $message = match ($change?->inquiry_activity_type) {
            null => "{$inquiry->title()} is already ".mb_strtolower($status->label()),
            InquiryActivityType::Reason => 'Reason saved',
            default => "{$inquiry->title()} is now ".mb_strtolower($status->label()),
        };
        $failed = false;
        // The customer hears it once, when the status changes; a better reason afterwards sends nothing.
        if ($change?->inquiry_activity_type === InquiryActivityType::Status && $inquiry instanceof DeliveryClaim && $status->needsReason()) {
            if ($this->emailsDecision($status)) {
                $failed = $this->notes->emailDecisions([$inquiry], $request->user()) === 0;
                $message .= $failed ? ', but the email could not be sent' : ', emailed to '.$inquiry->customerEmail();
            } else {
                $message .= '. The customer was not emailed, because this email is switched off';
            }
        }

        return $this->done($request, $inquiry, $message, ['head', 'outcome', 'history'], $failed);
    }

    protected function addNote(StoreNoteRequest $request, Inquiry $inquiry): RedirectResponse|JsonResponse
    {
        $note = $this->notes->addFromStaff($inquiry, $request->user(), $request->validated('note'), $request->type());
        $parts = ['notes-'.$request->type()->value, 'history'];

        if (! $request->emails()) {
            return $this->done($request, $inquiry, 'Note added', $parts);
        }

        return match ($this->notes->emailCustomer($note, $request->user())) {
            EmailResult::Sent => $this->done($request, $inquiry, 'Note added and emailed to '.$inquiry->customerEmail(), $parts),
            EmailResult::Failed => $this->done($request, $inquiry, 'Note added, but the email could not be sent', $parts, failed: true),
            EmailResult::Off => $this->done($request, $inquiry, 'Note added, but not emailed, because this email is switched off', $parts, failed: true),
        };
    }

    protected function emailNote(Request $request, Inquiry $inquiry, int $note): RedirectResponse|JsonResponse
    {
        // Through the inquiry, so a note of another one is a 404, and so is an admin note of a claim.
        $found = ($inquiry instanceof DeliveryClaim ? $inquiry->customerNotes() : $inquiry->notes())->findOrFail($note);
        $result = $this->notes->emailCustomer($found, $request->user());
        $message = match ($result) {
            EmailResult::Sent => 'Note emailed to '.$inquiry->customerEmail(),
            EmailResult::Failed => 'The email could not be sent',
            EmailResult::Off => 'Nothing was sent, because this email is switched off',
        };

        return $this->done($request, $inquiry, $message, ['notes-'.$found->inquiry_note_type->value, 'history'], failed: $result !== EmailResult::Sent);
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
