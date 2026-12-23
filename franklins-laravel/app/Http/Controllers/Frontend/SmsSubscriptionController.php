<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\SmsSubscribeRequest;
use App\Services\Sms\SmsSubscriptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class SmsSubscriptionController extends Controller
{
    /**
     * The home page's "Get discounts by text" form. JSON for sms.js, a redirect without JavaScript.
     * Spam gets the same answer but nothing is saved.
     */
    public function __invoke(SmsSubscribeRequest $request, SmsSubscriptions $subscriptions): JsonResponse|RedirectResponse
    {
        if (! $request->isSpam() && ! $subscriptions->subscribe($request->validated('phone'), $request->user()?->getKey(), $request->ip(), $request->userAgent())) {
            throw ValidationException::withMessages(['phone' => 'This number is already signed up.'])
                ->errorBag('sms')->redirectTo(route('home').'#sms');
        }

        $message = 'You\'re signed up for text messages. Thanks!';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 201)
            : redirect()->to(route('home').'#sms')->with('sms_signed_up', $message);
    }
}
