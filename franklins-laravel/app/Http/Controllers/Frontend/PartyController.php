<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class PartyController extends Controller
{
    /**
     * Weddings and parties enquiry page. PREVIEW: party.js validates the form
     * and shows the thank-you message; saving and emailing the enquiry is a
     * later task.
     */
    public function show(): View
    {
        return view('frontend.pages.party');
    }
}
