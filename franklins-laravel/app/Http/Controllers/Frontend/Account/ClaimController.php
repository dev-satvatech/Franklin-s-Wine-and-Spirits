<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Services\Account\AccountPage;
use App\Services\Account\CustomerClaims;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The customer's delivery and shipping claims, to read only. Looked up among their own, so anyone else's is a 404. */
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
}
