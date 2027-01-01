<?php

namespace App\Services\DoorDash;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Asks DoorDash about open deliveries it has been quiet about, because it sends an event three times at most. Also when DoorDash is
 * switched off, and with the credentials of the environment each delivery was booked in. Run every five minutes (routes/console.php).
 */
class DeliveryWatch
{
    private const QUIET_MINUTES = 10;

    /** After this long nothing changes any more; staff can still press "Refresh status". */
    private const DAYS = 3;

    private const AT_ONCE = 20;

    public function __construct(private readonly DoorDashBooking $booking, private readonly DoorDashSettings $settings) {}

    /** @return int how many were asked about */
    public function run(): int
    {
        $asked = $noAnswer = 0;
        $deliveries = $this->quiet()->with('order')->orderBy('delivery_checked_at')->orderBy('delivery_id')->limit(self::AT_ONCE)->get();

        foreach ($deliveries as $delivery) {
            if (! $this->settings->hasCredentials($delivery->delivery_environment)) {
                continue;
            }
            $asked++;
            try {
                $this->booking->refresh($delivery);
                $noAnswer = 0;
            } catch (DoorDashException $e) {
                // In the DoorDash log. Look at the others first next time.
                Delivery::query()->whereKey($delivery->getKey())->update(['delivery_checked_at' => now()]);
                if ($e->uncertain && ++$noAnswer === 2) {
                    break; // DoorDash is down
                }
            } catch (Throwable $e) {
                Log::error('DoorDash delivery not checked', ['delivery' => $delivery->getKey(), 'error' => $e->getMessage()]);
            }
        }

        return $asked;
    }

    public function hasWork(): bool
    {
        return $this->quiet()->exists();
    }

    /** @return Builder<Delivery> */
    private function quiet(): Builder
    {
        return Delivery::query()->active()->whereNotNull('delivery_environment')->where('delivery_booked_at', '>', now()->subDays(self::DAYS))
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $w) => $w->where('delivery_status', DeliveryStatus::Booking)->where('delivery_booked_at', '<', now()->subMinute()))
                ->orWhere(fn (Builder $w) => $w->where('delivery_status', '!=', DeliveryStatus::Booking)
                    ->where(fn (Builder $t) => $t->whereNull('delivery_checked_at')->orWhere('delivery_checked_at', '<', now()->subMinutes(self::QUIET_MINUTES)))));
    }
}
