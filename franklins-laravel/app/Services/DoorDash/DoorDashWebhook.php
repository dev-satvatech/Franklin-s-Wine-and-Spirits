<?php

namespace App\Services\DoorDash;

use App\Enums\DoorDashAction;
use App\Enums\DoorDashEnvironment;
use App\Enums\DoorDashLogStatus;
use App\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * What DoorDash tells about its deliveries. It signs nothing, but sends the secret of the Integrations page in the Authorization
 * header. Each environment has its own address and secret, and only reaches its own deliveries.
 */
class DoorDashWebhook
{
    public function __construct(private readonly DoorDashSettings $settings, private readonly DeliveryUpdater $updater, private readonly DoorDashLogger $log) {}

    public function isGenuine(Request $request, DoorDashEnvironment $environment): bool
    {
        $secret = $this->settings->webhookSecret($environment);
        $sent = self::sentSecrets((string) $request->header('Authorization'));
        if (self::has($sent, $secret)) {
            return true;
        }

        // Enough to see that the secret in the DoorDash portal is wrong, without letting strangers fill the log.
        RateLimiter::attempt('doordash-refused:'.$environment->value, 1, fn () => $this->log->write(
            $environment, DoorDashAction::Webhook, DoorDashLogStatus::Failed,
            $this->whyRefused($sent, $environment).' Until then, DoorDash’s updates don’t arrive. This is listed once in 10 minutes.', more: ['http_status' => 401],
        ), 600);

        return false;
    }

    /**
     * The secret as it may arrive: as typed in the DoorDash portal, with "Basic" in front, or encoded the way Basic Auth does, with or without a user name.
     *
     * @return list<string>
     */
    private static function sentSecrets(string $header): array
    {
        $plain = trim(preg_replace('/^(Authorization:\s*)?((Basic|Bearer)\s+)?/i', '', trim($header)));
        $decoded = (string) base64_decode($plain, true);

        return array_values(array_filter([$plain, $decoded, str_contains($decoded, ':') ? explode(':', $decoded, 2)[1] : '', rtrim($decoded, ':')], fn (string $secret) => $secret !== ''));
    }

    /** @param  list<string>  $sent */
    private static function has(array $sent, string $secret): bool
    {
        $found = false;
        foreach ($sent as $one) {
            $found = ($secret !== '' && hash_equals($secret, $one)) || $found;
        }

        return $found;
    }

    /** What to do about it, without the secret that was sent. @param  list<string>  $sent */
    private function whyRefused(array $sent, DoorDashEnvironment $environment): string
    {
        $name = $environment->label();
        foreach (DoorDashEnvironment::cases() as $other) {
            if ($other !== $environment && self::has($sent, $this->settings->webhookSecret($other))) {
                return "Refused a message: it came to the {$name} address with the {$other->label()} secret. In the DoorDash portal, use the address and the secret of the same environment.";
            }
        }

        foreach (DoorDashEnvironment::cases() as $any) {
            if (self::has($sent, $this->settings->credentials($any)['signing_secret'])) {
                return "Refused a message with the signing secret. In the DoorDash portal, edit the {$name} webhook and paste the {$name} webhook secret of the Integrations page instead.";
            }
        }

        return $sent === []
            ? "Refused a message without a secret. In the DoorDash portal, edit the {$name} webhook, choose Basic Auth and paste the {$name} webhook secret of the Integrations page. If it is there already, the web server drops the Authorization header."
            : 'Refused a message with a wrong secret: it has '.strlen($sent[0]).' characters, and the right one has '.strlen($this->settings->webhookSecret($environment)).". Copy the {$name} webhook secret with the Copy button of the Integrations page, and paste it in the {$name} webhook of the DoorDash portal. An older secret stops working when a new one is made.";
    }

    /** @param  array<string, mixed>  $payload @throws Throwable after logging it: with an error for an answer, DoorDash sends the event again */
    public function receive(DoorDashEnvironment $environment, array $payload): void
    {
        $text = fn (string $key) => is_scalar($payload[$key] ?? null) ? trim((string) $payload[$key]) : '';
        $event = mb_substr($text('event_name') ?: $text('event_type'), 0, 60);
        $id = $text('external_delivery_id');
        $delivery = $id === '' ? null : Delivery::query()->with('order')->where('delivery_environment', $environment)->where('delivery_external_delivery_id', $id)->first();
        $write = fn (DoorDashLogStatus $status, string $message, array $more = []) => $this->log->write(
            $environment, DoorDashAction::Webhook, $status, ($event === '' ? 'No event name' : $event).'. '.$message, $delivery?->order?->order_number, $id ?: null, $more + ['request' => $payload],
        );

        if ($event === '' || $delivery === null) {
            $write(DoorDashLogStatus::Ignored, $event === '' ? 'Nothing was changed.' : 'This delivery was not booked here.', ['http_status' => 200]);

            return;
        }

        try {
            // The same event has the same times each time it is sent.
            $times = $text('created_at').'|'.$text('updated_at');
            $key = hash('sha256', strtolower($event).'|'.($times === '|' ? json_encode($payload) : $times));
            $update = $this->updater->apply($delivery, $event, $payload, $key);
        } catch (Throwable $e) {
            $write(DoorDashLogStatus::Failed, 'Could not be processed. DoorDash will send it again.', ['http_status' => 500, 'error' => $e::class]);
            throw $e;
        }
        $write($update->moved() ? DoorDashLogStatus::Success : DoorDashLogStatus::Ignored, $update->message, ['http_status' => 200]);
    }
}
