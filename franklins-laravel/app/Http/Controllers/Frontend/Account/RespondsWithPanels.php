<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Services\Account\AccountPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The answer after a change in My Account. account.js asks for JSON and gets the message plus the new HTML of the
 * tabs that changed (the same Blade partials as the page). Without JavaScript: back to the tab with the message.
 */
trait RespondsWithPanels
{
    /** @param  list<string>  $panels  tabs to send again */
    protected function changed(Request $request, string $tab, string $message, array $panels): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->to(AccountPage::url($tab))->with('status', $message);
        }

        $page = app(AccountPage::class);
        $html = [];
        foreach ($panels as $panel) {
            $html[$panel] = view('frontend.account.panels.'.$panel, $page->panel($panel, $request->user()))->render();
        }

        return response()->json(['message' => $message, 'panels' => $html]);
    }
}
