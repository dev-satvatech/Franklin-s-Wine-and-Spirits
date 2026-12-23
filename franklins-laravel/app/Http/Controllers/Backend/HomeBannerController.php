<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Storefront\HomeBannerRequest;
use App\Http\Requests\Backend\Storefront\ReorderHomeBannersRequest;
use App\Models\HomeBanner;
use App\Services\Storefront\HomeBanners;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admins manage the home page's slider (the "manage-storefront" gate on the routes). The list is in PagesController. */
class HomeBannerController extends Controller
{
    public function __construct(private readonly HomeBanners $banners) {}

    public function create(): View
    {
        return view('backend.pages.banner-form', ['banner' => new HomeBanner]);
    }

    public function store(HomeBannerRequest $request): RedirectResponse
    {
        return $this->save($request, new HomeBanner);
    }

    public function edit(HomeBanner $banner): View
    {
        return view('backend.pages.banner-form', ['banner' => $banner]);
    }

    public function update(HomeBannerRequest $request, HomeBanner $banner): RedirectResponse
    {
        return $this->save($request, $banner);
    }

    public function reorder(ReorderHomeBannersRequest $request): RedirectResponse|JsonResponse
    {
        $this->banners->reorder($request->ids());

        return $this->done($request, 'New order saved.');
    }

    public function enable(Request $request, HomeBanner $banner): RedirectResponse|JsonResponse
    {
        $this->banners->setActive($banner, true);

        return $this->done($request, 'The banner is on the home page.');
    }

    public function disable(Request $request, HomeBanner $banner): RedirectResponse|JsonResponse
    {
        $this->banners->setActive($banner, false);

        return $this->done($request, 'The banner is off the home page.');
    }

    /** The uploaded images go with it. */
    public function destroy(Request $request, HomeBanner $banner): RedirectResponse|JsonResponse
    {
        $this->banners->delete($banner);

        return $this->done($request, 'Banner deleted.');
    }

    private function save(HomeBannerRequest $request, HomeBanner $banner): RedirectResponse
    {
        $this->banners->save($banner, $request->fields(), $request->images(), $request->boolean('remove_phone_image'));

        return redirect()->route('admin.pages.index')->with('status', 'Banner saved.');
    }

    private function done(Request $request, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->route('admin.pages.index')->with('status', $message);
    }
}
