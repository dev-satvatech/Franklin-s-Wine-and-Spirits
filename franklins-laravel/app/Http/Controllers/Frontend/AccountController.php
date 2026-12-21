<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Customer account home. A placeholder until the account pages are scoped (D029). */
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('frontend.account.show', ['user' => $request->user()]);
    }
}
