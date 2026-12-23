<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Account\ClaimNoteRequest;
use App\Services\Account\AccountPage;
use App\Services\Account\CustomerClaims;
use App\Services\Inquiries\InquiryNotes;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The customer's delivery and shipping claims. Looked up among their own, so anyone else's is a 404. */
class ClaimController extends Controller
{
    public function __construct(private readonly CustomerClaims $claims) {}

    public function index(): RedirectResponse
    {
        return redirect()->to(AccountPage::url('claims'));
    }

    public function show(Request $request, int $claim): View
    {
        return view('frontend.account.claims.show', ['c' => $this->claims->details($this->claims->find($request->user(), $claim))]);
    }

    /** JSON for claim.js, a redirect without JavaScript. */
    public function storeNote(ClaimNoteRequest $request, InquiryNotes $notes, int $claim): JsonResponse|RedirectResponse
    {
        $found = $this->claims->find($request->user(), $claim);
        abort_unless($this->claims->canWrite($found), 403);

        $note = $notes->addFromCustomer($found, $request->user(), $request->validated('note'));
        $message = match (true) {
            ! $request->boolean('email_copy') => 'Your note is added.',
            $notes->emailCopy($note, $request->user()) => 'Your note is added, and a copy is on its way to '.$request->user()->email.'.',
            default => 'Your note is added, but we could not email you a copy.',
        };

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'notes' => view('frontend.account.claims.notes', ['notes' => $this->claims->notes($found)])->render()], 201)
            : redirect()->to(route('account.claims.show', $found).'#claim-notes')->with('note_status', $message);
    }
}
