<?php

namespace App\Services\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** A customer's orders and figures: by account, or by email address for orders without one. */
class CustomerHistory
{
    /** Cancelled and refunded orders are not money spent. */
    public const NOT_SPENT = [OrderStatus::Cancelled->value, OrderStatus::Refunded->value];

    public function __construct(private readonly OrderText $text) {}

    /** @return Builder<Order> */
    public function orders(?int $userId, string $email): Builder
    {
        return $userId !== null
            ? Order::query()->where('user_id', $userId)
            : Order::query()->whereNull('user_id')->where('order_email', $email);
    }

    /** @return array{orders: int, spent: string, average: string, last: string} cancelled and refunded orders are not money spent */
    public function figures(?int $userId, string $email): array
    {
        $orders = $this->orders($userId, $email)->toBase();
        $all = (clone $orders)->selectRaw('COUNT(*) AS n, MAX(order_placed_at) AS last')->first();
        $kept = $orders->whereNotIn('order_status', self::NOT_SPENT)
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(order_total), 0) AS spent')->first();
        $spent = Money::toCents($kept->spent);

        return [
            'orders' => (int) $all->n,
            'spent' => Money::format($spent),
            'average' => $kept->n > 0 ? Money::format((int) round($spent / $kept->n)) : '—',
            'last' => $all->last ? $this->text->local(CarbonImmutable::parse($all->last, 'UTC'))->format('M j') : '—',
        ];
    }

    public function since(?User $user): string
    {
        return $user ? 'Customer since '.$this->text->local($user->created_at)->year : 'Guest, no account';
    }

    public function initials(?string $first, ?string $last): string
    {
        return mb_strtoupper(mb_substr((string) $first, 0, 1).mb_substr((string) $last, 0, 1));
    }
}
