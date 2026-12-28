<?php

namespace App\Services\Account;

use App\Enums\AddressType;
use App\Models\Order;
use App\Models\User;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use App\Support\Money;
use Illuminate\Pagination\LengthAwarePaginator;

/** What each My Account tab shows. Everything is read through the signed-in customer's own relationships. */
class AccountPage
{
    public const ORDERS_PER_PAGE = 20;

    /** Tab name (also the #hash in the address) => label, in sidebar order. account.js reads the names from the page. */
    public const TABS = [
        'dashboard' => 'Dashboard',
        'orders' => 'Orders',
        'claims' => 'Delivery & Shipping Claims',
        'account-details' => 'Account Details',
        'addresses' => 'Addresses',
        'wishlist' => 'Wishlist',
    ];

    /** Tabs that need a permission. Everyone sees their dashboard and account details. */
    private const PERMISSIONS = [
        'orders' => 'account.orders',
        'claims' => 'account.claims',
        'addresses' => 'account.addresses',
        'wishlist' => 'account.wishlist',
    ];

    public function __construct(
        private readonly WishlistService $wishlist,
        private readonly StoreDetails $store,
        private readonly CustomerClaims $claims,
    ) {}

    /** The tabs this customer has, in sidebar order. @return array<string, string> name => label */
    public static function tabs(User $user): array
    {
        return array_filter(self::TABS, fn (string $tab) => ! isset(self::PERMISSIONS[$tab]) || $user->can(self::PERMISSIONS[$tab]), ARRAY_FILTER_USE_KEY);
    }

    /** The address of a tab, e.g. "/account#orders". */
    public static function url(string $tab, array $query = []): string
    {
        return route('account', $query).'#'.$tab;
    }

    /**
     * The view data for one tab (resources/views/frontend/account/panels/{tab}).
     *
     * @return array<string, mixed>
     */
    public function panel(string $tab, User $user, int $page = 1): array
    {
        return ['user' => $user] + match ($tab) {
            'dashboard' => $this->dashboard($user),
            'orders' => $this->orders($user, $page),
            'claims' => ['claims' => $this->claims->rows($user)],
            'account-details' => [],
            'addresses' => $this->addresses($user),
            'wishlist' => ['entries' => $this->wishlist->entries($user)],
        };
    }

    /** @return array<string, mixed> */
    private function dashboard(User $user): array
    {
        $user->loadCount(['orders', 'wishlists', 'addresses']);
        $tabs = self::tabs($user);
        $latest = isset($tabs['orders']) ? $this->newestFirst($user)->first() : null;

        return ['tabs' => $tabs, 'latest' => $latest ? $this->orderRow($latest) : null];
    }

    /** @return array<string, mixed> */
    private function orders(User $user, int $page): array
    {
        $orders = $this->newestFirst($user)->paginate(self::ORDERS_PER_PAGE, page: max(1, $page));
        // A page past the end (an old link, say) shows the last page.
        if ($orders->isEmpty() && $orders->currentPage() > 1) {
            $orders = $this->newestFirst($user)->paginate(self::ORDERS_PER_PAGE, page: $orders->lastPage());
        }

        /** @var LengthAwarePaginator $orders */
        return [
            'orders' => $orders->through(fn (Order $order) => $this->orderRow($order)),
            'reviewUrl' => $this->store->all()['google_review_url'],
        ];
    }

    /** @return array<string, mixed> */
    private function addresses(User $user): array
    {
        $addresses = $user->addresses()->orderByDesc('user_address_is_default')->orderBy('user_address_id')->get();

        return [
            'billing' => $addresses->firstWhere('user_address_type', AddressType::Billing),
            'shipping' => $addresses->where('user_address_type', AddressType::Shipping)->values(),
        ];
    }

    /** @return array{number: string, url: string, date: string, status: string, statusKey: string, total: string} */
    private function orderRow(Order $order): array
    {
        return [
            'number' => '#'.$order->order_number,
            'url' => route('account.orders.show', $order->order_number),
            'date' => $order->order_placed_at->timezone(StoreSettings::timezone())->format('M j, Y'),
            'status' => $order->order_status->customerLabel($order->order_fulfilment),
            'statusKey' => $order->order_status->value,
            'total' => Money::format(Money::toCents($order->order_total)),
        ];
    }

    private function newestFirst(User $user)
    {
        return $user->orders()->orderByDesc('order_placed_at')->orderByDesc('order_id');
    }
}
