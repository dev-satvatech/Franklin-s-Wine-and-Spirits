<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\DeliveryClaimRequest;
use App\Services\Orders\DeliveryClaimService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class DeliveryClaimController extends Controller
{
    /**
     * Save the claim and email it to the store. JSON for claims.js, a redirect without JavaScript.
     * Spam gets the same answer but nothing is saved or sent.
     */
    public function __invoke(DeliveryClaimRequest $request, DeliveryClaimService $claims): JsonResponse|RedirectResponse
    {
        if (! $request->isSpam()) {
            $claims->submit($request->claimData(), $request->user());
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Thanks! We\'ve got your claim.'], 201)
            : redirect()->route('policy', 'delivery-shipping-claims')->with('claim_sent', $request->string('email_address')->toString());
    }
}
