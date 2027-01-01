<?php

namespace App\Services\Admin;

use App\Models\Delivery;
use App\Models\DoorDashLog;
use App\Services\Catalog\SearchTerms;
use App\Services\DoorDash\DoorDashWords;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/** The lists of the DoorDash page, newest first, as rows ready to show. Always of one environment. */
class DoorDashListing
{
    public const PER_PAGE = 25;

    public function __construct(private readonly OrderText $text, private readonly DoorDashText $doorDash) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function deliveries(DoorDashFilters $filters): LengthAwarePaginator
    {
        [$from, $until] = $filters->period();

        return Delivery::query()->bookedWithDoorDash($filters->environment)->with(['order', 'bookedBy'])
            ->when($filters->status !== '', fn (Builder $q) => $q->where('delivery_status', $filters->status))
            ->when($from, fn (Builder $q) => $q->where('delivery_booked_at', '>=', $from))
            ->when($until, fn (Builder $q) => $q->where('delivery_booked_at', '<', $until))
            ->when($filters->search !== '', fn (Builder $q) => $this->searchDeliveries($q, $filters))
            ->orderByDesc('delivery_id')
            ->paginate(self::PER_PAGE)->withQueryString()->through(fn (Delivery $delivery) => $this->delivery($delivery));
    }

    /** @return array<string, mixed> */
    public function delivery(Delivery $delivery): array
    {
        $order = $delivery->order;

        return $this->doorDash->trip($delivery) + [
            'order' => $order->order_number,
            'orderUrl' => Gate::allows('orders.view') ? route('admin.orders.show', $order) : null,
            'customer' => trim($order->order_first_name.' '.$order->order_last_name),
            'phone' => $this->text->phone($order->order_phone),
            'bookedDate' => $delivery->delivery_booked_at ? $this->text->local($delivery->delivery_booked_at)->format('M j, Y') : '—',
            'bookedTime' => $delivery->delivery_booked_at ? $this->text->local($delivery->delivery_booked_at)->format('g:i A') : '',
        ];
    }

    /** @return list<array{text: string, time: string}> what DoorDash reported, newest first */
    public function timeline(Delivery $delivery): array
    {
        return $delivery->events()->orderByDesc('delivery_event_occurred_at')->orderByDesc('delivery_event_id')->get()
            ->map(fn ($event) => ['text' => ucfirst(DoorDashWords::status($event->delivery_event_partner_status)), 'time' => $this->text->local($event->delivery_event_occurred_at)->format('M j, g:i:s A')])
            ->push(...$delivery->delivery_booked_at ? [['text' => 'Booking sent to DoorDash', 'time' => $this->text->local($delivery->delivery_booked_at)->format('M j, g:i:s A')]] : [])
            ->all();
    }

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function logs(DoorDashFilters $filters): LengthAwarePaginator
    {
        [$from, $until] = $filters->period();

        return DoorDashLog::query()->with('user')->where('doordash_log_environment', $filters->environment)
            ->when($filters->status !== '', fn (Builder $q) => $q->where('doordash_log_status', $filters->status))
            ->when($filters->action, fn (Builder $q, $action) => $q->where('doordash_log_action', $action))
            ->when($from, fn (Builder $q) => $q->where('doordash_log_created_at', '>=', $from))
            ->when($until, fn (Builder $q) => $q->where('doordash_log_created_at', '<', $until))
            ->when($filters->search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereRaw(self::like('doordash_log_delivery_id'), [SearchTerms::contains($filters->search)])
                ->when($filters->orderNumber() !== null, fn (Builder $o) => $o->orWhere('doordash_log_order_number', $filters->orderNumber()))))
            ->orderByDesc('doordash_log_id')
            ->paginate(self::PER_PAGE)->withQueryString()->through(fn (DoorDashLog $log) => $this->log($log));
    }

    /** The lines of one delivery. @return list<array<string, mixed>> */
    public function logsOf(Delivery $delivery): array
    {
        return DoorDashLog::query()->with('user')->where('doordash_log_environment', $delivery->delivery_environment)->where('doordash_log_delivery_id', $delivery->delivery_external_delivery_id)
            ->orderByDesc('doordash_log_id')->limit(200)->get()->map(fn (DoorDashLog $log) => $this->log($log))->all();
    }

    /** Order number, DoorDash's or our delivery ID, customer's name or phone number. */
    private function searchDeliveries(Builder $query, DoorDashFilters $filters): void
    {
        $digits = preg_replace('/\D/', '', $filters->search);

        $query->where(fn (Builder $q) => $q
            ->whereRaw(self::like('delivery_external_delivery_id'), [SearchTerms::contains($filters->search)])
            ->orWhereRaw(self::like('delivery_support_reference'), [SearchTerms::contains($filters->search)])
            ->orWhereHas('order', function (Builder $order) use ($filters, $digits) {
                $order->where(function (Builder $o) use ($filters, $digits) {
                    $o->where(function (Builder $name) use ($filters) {
                        foreach (SearchTerms::words($filters->search) ?: [$filters->search] as $word) {
                            $name->where(fn (Builder $w) => $w->whereRaw(self::like('order_first_name'), [SearchTerms::contains($word)])->orWhereRaw(self::like('order_last_name'), [SearchTerms::contains($word)]));
                        }
                    })
                        ->when($filters->orderNumber() !== null, fn (Builder $w) => $w->orWhere('order_number', $filters->orderNumber()))
                        ->when(strlen($digits) >= 4 && preg_match('/^[\d\s().+-]+$/', $filters->search), fn (Builder $w) => $w->orWhereRaw(self::like('order_phone'), [SearchTerms::contains(strlen($digits) === 11 ? substr($digits, 1) : $digits)]));
                });
            }));
    }

    private static function like(string $column): string
    {
        return "{$column} LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'";
    }

    /** @return array<string, mixed> */
    private function log(DoorDashLog $log): array
    {
        $time = $this->text->local($log->doordash_log_created_at);
        $json = fn (?array $data) => $data ? json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;

        return [
            'id' => $log->getKey(),
            'date' => $time->format('M j, Y'),
            'time' => $time->format('g:i:s A'),
            'order' => $log->doordash_log_order_number,
            'orderUrl' => $log->doordash_log_order_number && Gate::allows('orders.view') ? route('admin.orders.show', $log->doordash_log_order_number) : null,
            'delivery' => $log->doordash_log_delivery_id,
            'action' => $log->doordash_log_action->label(),
            'status' => $log->doordash_log_status,
            'message' => $log->doordash_log_message,
            'by' => $log->user?->fullName(),
            'http' => $log->doordash_log_http_status,
            'duration' => $log->doordash_log_duration_ms !== null ? number_format($log->doordash_log_duration_ms).' ms' : null,
            'code' => $log->doordash_log_error_code,
            'error' => $log->doordash_log_error,
            'request' => $json($log->doordash_log_request),
            'response' => $json($log->doordash_log_response),
        ];
    }
}
