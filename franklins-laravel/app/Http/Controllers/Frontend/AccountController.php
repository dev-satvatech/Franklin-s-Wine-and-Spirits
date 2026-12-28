<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Account\AccountPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** My Account (/account): one page with every tab the customer has. The #hash picks the tab in the browser (account.js). */
class AccountController extends Controller
{
    public function show(Request $request, AccountPage $page): View
    {
        $panels = [];
        foreach (array_keys(AccountPage::tabs($request->user())) as $tab) {
            $panels[$tab] = $page->panel($tab, $request->user(), $request->integer('page', 1));
        }

        return view('frontend.account.show', ['panels' => $panels]);
    }
}
