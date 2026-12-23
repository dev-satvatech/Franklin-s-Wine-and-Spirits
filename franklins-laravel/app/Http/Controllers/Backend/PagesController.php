<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\Storefront\HomeBanners;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pages & Banners (the "manage-storefront" gate on the routes). The Pages tab has no content yet. */
class PagesController extends Controller
{
    /** JSON is the list of banners alone, for the scripts. */
    public function __invoke(Request $request, HomeBanners $banners): View|JsonResponse
    {
        if ($request->query('tab') === 'pages') {
            return view('backend.pages.index', ['tab' => 'pages']);
        }
        $data = ['banners' => $banners->managed()];

        return $request->wantsJson()
            ? response()->json(['list' => view('backend.pages.partials.banner-list', $data)->render()])
            : view('backend.pages.index', $data + ['tab' => 'banners']);
    }
}
