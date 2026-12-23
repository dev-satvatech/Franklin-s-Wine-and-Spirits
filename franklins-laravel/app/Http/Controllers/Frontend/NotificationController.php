<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Notifications\SiteNotifications;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** /notifications. "Load More" asks the same address, with ?cursor=, for JSON; without JavaScript it is a normal link. */
    public function __invoke(Request $request, SiteNotifications $notifications): View|JsonResponse
    {
        $page = $notifications->published();

        // The two answers share an address, so no browser or proxy may keep one for the other.
        return $request->expectsJson()
            ? response()->json([
                'html' => view('frontend.notifications.partials.cards', ['notifications' => $page])->render(),
                'next' => $page->nextPageUrl(),
            ])->header('Vary', 'Accept')->header('Cache-Control', 'no-store, private')
            : view('frontend.notifications.index', ['notifications' => $page]);
    }
}
