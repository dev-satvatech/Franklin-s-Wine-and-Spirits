<?php

namespace App\Services\DoorDash;

use App\Enums\DoorDashAction;
use App\Enums\DoorDashEnvironment;
use App\Enums\DoorDashLogStatus;
use App\Models\Delivery;
use App\Models\DoorDashLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes the DoorDash log. Credentials and tokens are never handed to it; clean() is a second look that takes out everything that is
 * called like one, or has the value of a saved one. Call it after a transaction, not in it, so a rollback doesn't take the line along.
 */
class DoorDashLogger
{
    private const REMOVED = '[removed]';

    /** DoorDash's own error codes are in "code", so that is not here. */
    private const SECRET_KEYS = '/authori[sz]ation|secret|token|password|jwt|signature|credential|api_?key|^key_?id$|developer_?id|cookie/i';

    /** Where the driver is now is nobody's business later. */
    private const DROPPED_KEYS = ['dasher_location', 'dasher_dropoff_phone_number', 'dasher_pickup_phone_number'];

    private const FREE_TEXT_KEYS = '/instruction|note|message|reason|comment/i';

    private const PHONE = '/(?<!\d)(?:\+?1[-. ]?)?\(?\d{3}\)?[-. ]?\d{3}[-. ]?(\d{4})(?!\d)/';

    public function __construct(private readonly DoorDashSettings $settings) {}

    /**
     * @param  array<string, mixed>  $more  columns without "doordash_log_": http_status, duration_ms, error_code, error, request, response
     */
    public function write(DoorDashEnvironment $environment, DoorDashAction $action, DoorDashLogStatus $status, string $message, ?int $orderNumber = null, ?string $deliveryId = null, array $more = []): void
    {
        try {
            $values = ['error' => $this->cleanText((string) ($more['error'] ?? '')) ?: null, 'error_code' => Str::limit($this->cleanText((string) ($more['error_code'] ?? '')), 90) ?: null]
                + ['request' => $this->clean($more['request'] ?? null), 'response' => $this->clean($more['response'] ?? null)] + $more;
            $columns = [];
            foreach ($values as $name => $value) {
                $columns['doordash_log_'.$name] = $value;
            }

            DoorDashLog::create($columns + [
                'doordash_log_environment' => $environment,
                'doordash_log_action' => $action,
                'doordash_log_status' => $status,
                'doordash_log_order_number' => $orderNumber,
                'doordash_log_delivery_id' => $deliveryId === null ? null : mb_substr($deliveryId, 0, 64),
                'user_id' => auth('admin')->id(),
                'doordash_log_message' => Str::limit($this->cleanText($message), 480),
            ]);
        } catch (Throwable $e) {
            // A booking must not fail because its log line did. Only the kind of error: a database error repeats the values.
            Log::error('DoorDash log not written', ['action' => $action->value, 'order' => $orderNumber, 'error' => $e::class]);
        }
    }

    /** @param  array<string, mixed>  $more */
    public function about(Delivery $delivery, DoorDashAction $action, DoorDashLogStatus $status, string $message, array $more = []): void
    {
        $this->write($delivery->delivery_environment, $action, $status, $message, $delivery->order?->order_number, $delivery->delivery_external_delivery_id, $more);
    }

    /** Without secrets and with masked phone numbers. */
    public function clean(mixed $value, string $key = ''): mixed
    {
        if ($key !== '' && preg_match(self::SECRET_KEYS, $key)) {
            return self::REMOVED;
        }
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $name => $each) {
                if (! in_array($name, self::DROPPED_KEYS, true)) {
                    $clean[$name] = $this->clean($each, (string) $name);
                }
            }

            return $clean;
        }
        if (! is_string($value) && ! is_int($value)) {
            return $value;
        }
        if (str_contains(strtolower($key), 'phone')) {
            return '•••'.substr(preg_replace('/\D/', '', (string) $value), -4);
        }
        if (is_int($value)) {
            return $value;
        }

        return $this->cleanText(preg_match(self::FREE_TEXT_KEYS, $key) ? preg_replace(self::PHONE, '•••$1', $value) : $value);
    }

    private function cleanText(string $text): string
    {
        $text = str_replace($this->settings->secrets(), self::REMOVED, $text);
        // A token, wherever it comes from.
        $text = preg_replace('/\beyJ[\w-]+\.[\w-]+\.[\w-]*/', self::REMOVED, $text);

        return preg_replace('/\b(Bearer|Basic)\s+[\w.~+\/=-]{8,}/i', '$1 '.self::REMOVED, $text);
    }
}
