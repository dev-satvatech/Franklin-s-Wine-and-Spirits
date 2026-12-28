<?php

namespace App\Http\Controllers\Backend;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Http\Requests\Backend\Catalog\SaveCouponRequest;
use App\Models\Coupon;
use App\Services\Admin\Catalog\CouponDetails;
use App\Services\Admin\Catalog\CouponListing;
use App\Services\Catalog\CatalogEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CouponController extends CatalogController
{
    private const TABLE = 'backend.catalog.coupons-list';

    public function __construct(private readonly CouponDetails $details) {}

    public function index(Request $request, CouponListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, self::TABLE, [
            'title' => 'Coupons', 'add' => ['url' => route('admin.coupons.create'), 'label' => 'Add coupon', 'can' => 'coupons.create'], 'deletes' => 'coupons.delete',
            'intro' => 'Promo codes for the cart. Every code that can be used today is also on the Our Deals page.',
        ]);
    }

    /** Sizes for the two product fields, while typing. */
    public function products(Request $request): JsonResponse
    {
        return response()->json($this->details->searchProducts(is_string($request->query('q')) ? trim($request->query('q')) : ''));
    }

    public function create(): View
    {
        return $this->page(new Coupon([
            'coupon_status' => CouponStatus::Active, 'coupon_discount_type' => CouponDiscountType::Percentage,
            'coupon_allow_free_delivery' => false, 'coupon_individual_use' => false, 'coupon_minimum_spend' => 0,
            'coupon_usage_limit' => 0, 'coupon_usage_per_user' => 0, 'coupon_usage_limit_product' => 0,
        ]));
    }

    public function store(SaveCouponRequest $request, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->saveCoupon($coupon = new Coupon, $request->fields(), $request->user());

        return $this->added($request, 'Coupon added.', route('admin.coupons.show', $coupon));
    }

    public function show(Coupon $coupon): View
    {
        return $this->page($coupon, ['scope' => $this->details->scope($coupon), 'usage' => $this->details->usage($coupon)]);
    }

    public function update(SaveCouponRequest $request, Coupon $coupon, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->saveCoupon($coupon, $request->fields(), $request->user());
        $coupon->refresh();

        return $this->saved($request, 'Coupon saved', [
            'head' => view('backend.catalog.partials.coupon-head', ['coupon' => $coupon])->render(),
            'scope' => view('backend.catalog.partials.coupon-scope', ['scope' => $this->details->scope($coupon)])->render(),
            'usage' => view('backend.catalog.partials.coupon-usage', ['coupon' => $coupon, 'usage' => $this->details->usage($coupon)])->render(),
        ], route('admin.coupons.show', $coupon));
    }

    public function destroy(Request $request, Coupon $coupon, CouponListing $listing, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->deleteCoupon($coupon, $request->user());

        return $this->deleted($request, 'Coupon deleted', $listing, self::TABLE);
    }

    /** @param  array<string, mixed>  $more */
    private function page(Coupon $coupon, array $more = []): View
    {
        return view('backend.catalog.coupon', $more + [
            'coupon' => $coupon,
            'departments' => $this->details->departments($coupon),
            'products' => $this->details->products($coupon),
        ]);
    }
}
