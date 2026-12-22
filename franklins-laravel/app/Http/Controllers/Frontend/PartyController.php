<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\EventEnquiryRequest;
use App\Services\Events\EventEnquiryService;
use App\Services\Settings\StoreDetails;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PartyController extends Controller
{
    /** Weddings, parties and events page with the enquiry form. */
    public function show(StoreDetails $store): View
    {
        return view('frontend.pages.party', ['storeEmail' => $store->all()['email']]);
    }

    /**
     * Save the enquiry and email it to the store. JSON for party.js, a redirect without JavaScript.
     * Spam gets the same answer but nothing is saved or sent.
     */
    public function store(EventEnquiryRequest $request, EventEnquiryService $enquiries): JsonResponse|RedirectResponse
    {
        if (! $request->isSpam()) {
            $enquiries->submit($request->enquiryData());
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Thanks! We\'ve got your enquiry.'], 201);
        }

        return redirect()->to(route('party').'#enquiry')->with('enquiry_sent', [
            'name' => $request->string('first_name')->toString(),
            'via' => $request->string('contact_by')->toString(),
        ]);
    }
}
