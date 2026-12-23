<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class PolicyController extends Controller
{
    /** A policy or legal page. The route only lets through the pages listed in config/policies.php. */
    public function __invoke(string $policy): View
    {
        return view('frontend.pages.policy', ['slug' => $policy, ...config("policies.{$policy}")]);
    }
}
