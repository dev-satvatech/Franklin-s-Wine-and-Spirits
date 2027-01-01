<?php

namespace App\Services\DoorDash;

use App\Enums\DoorDashAction;
use App\Enums\DoorDashEnvironment;
use App\Enums\DoorDashLogStatus;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The DoorDash Drive API: https://developer.doordash.com/en-US/api/drive. Every request is in the DoorDash log. Nothing is tried again
 * by itself, because a booking costs money. Call it outside a database transaction.
 */
class DoorDashClient
{
    public function __construct(private readonly DoorDashSettings $settings, private readonly DoorDashLogger $log) {}

    /** @param  array<string, mixed>  $body  DoorDashRequest::quote() @return array<string, mixed> @throws DoorDashException */
    public function quote(DoorDashEnvironment $environment, array $body, int $orderNumber): array
    {
        return $this->send($environment, DoorDashAction::Rate, 'POST', '/quotes', $body['external_delivery_id'], $orderNumber, $body, fn (array $data) => is_numeric($data['fee'] ?? null)
            ? 'Rate: '.Money::format((int) $data['fee']).(($data['tax'] ?? 0) > 0 ? ' plus '.Money::format((int) $data['tax']).' tax' : '').'.'
            : null);
    }

    /** Books the driver for a rate. @return array<string, mixed> @throws DoorDashException */
    public function accept(DoorDashEnvironment $environment, string $id, int $orderNumber, int $tipCents): array
    {
        return $this->send($environment, DoorDashAction::Booking, 'POST', "/quotes/{$id}/accept", $id, $orderNumber, ['tip' => $tipCents],
            fn () => 'DoorDash accepted the booking'.($tipCents > 0 ? ', with a tip of '.Money::format($tipCents) : '').'.');
    }

    /** @return array<string, mixed> @throws DoorDashException */
    public function delivery(DoorDashEnvironment $environment, string $id, ?int $orderNumber): array
    {
        return $this->send($environment, DoorDashAction::StatusCheck, 'GET', "/deliveries/{$id}", $id, $orderNumber, null,
            fn (array $data) => is_string($data['delivery_status'] ?? null) ? 'DoorDash says: '.DoorDashWords::status($data['delivery_status']).'.' : null);
    }

    /** @return array<string, mixed> @throws DoorDashException */
    public function cancel(DoorDashEnvironment $environment, string $id, ?int $orderNumber): array
    {
        return $this->send($environment, DoorDashAction::Cancellation, 'PUT', "/deliveries/{$id}/cancel", $id, $orderNumber, [], fn () => 'DoorDash cancelled the booking.');
    }

    /** Asks for a delivery that doesn't exist: "not found" means that the credentials work. Books nothing. @throws DoorDashException */
    public function test(DoorDashEnvironment $environment): void
    {
        $id = 'connection-test-'.Str::lower(Str::random(10));
        $this->send($environment, DoorDashAction::ConnectionTest, 'GET', "/deliveries/{$id}", $id, null, null, fn () => 'The credentials work.', fine: 404);
    }

    /**
     * @param  array<string, mixed>|null  $body  null: a request without one
     * @param  callable(array<string, mixed>): ?string  $success  what to log; null: the answer misses what it is for
     * @return array<string, mixed>
     *
     * @throws DoorDashException
     */
    private function send(DoorDashEnvironment $environment, DoorDashAction $action, string $method, string $path, string $id, ?int $orderNumber, ?array $body, callable $success, ?int $fine = null): array
    {
        $write = fn (DoorDashLogStatus $status, string $message, array $more = []) => $this->log->write(
            $environment, $action, $status, $message, $orderNumber, $id, $more + ['request' => ['method' => $method, 'path' => $path] + ($body ? ['body' => $body] : [])],
        );

        if (! $this->settings->hasCredentials($environment)) {
            $write(DoorDashLogStatus::Failed, $message = "The DoorDash {$environment->label()} credentials are missing. Fill them in on the Integrations page.");
            throw new DoorDashException($message);
        }

        $start = hrtime(true);
        $duration = fn () => (int) ((hrtime(true) - $start) / 1_000_000);
        try {
            $response = Http::baseUrl(config('doordash.url'))
                ->withToken(DoorDashToken::make($this->settings->credentials($environment)))
                ->acceptJson()->asJson()->connectTimeout(10)->timeout((int) config('doordash.timeout'))->withoutRedirecting()
                ->send($method, $path, $body === null ? [] : ['json' => $body ?: (object) []]);
        } catch (ConnectionException $e) {
            $write(DoorDashLogStatus::Failed, $message = 'DoorDash did not answer.', ['duration_ms' => $duration(), 'error' => $e->getMessage()]);
            throw new DoorDashException($message, uncertain: true);
        }

        $data = is_array($response->json()) ? $response->json() : [];
        $answer = ['http_status' => $response->status(), 'duration_ms' => $duration(), 'response' => $data ?: null];
        $done = $response->successful() || $response->status() === $fine ? $success($data) : null;
        if ($done !== null) {
            $write(DoorDashLogStatus::Success, $done, $answer);

            return $data;
        }

        $message = self::explain($response, $data);
        $write(DoorDashLogStatus::Failed, $message, $answer + ['error_code' => is_scalar($data['code'] ?? null) ? (string) $data['code'] : null, 'error' => self::theirWords($data)]);

        throw new DoorDashException($message, $response->status(), uncertain: $response->successful() || $response->serverError());
    }

    /** @param  array<string, mixed>  $data */
    private static function explain(Response $response, array $data): string
    {
        $words = self::theirWords($data);
        $words = $words === null ? '' : ' DoorDash says: '.Str::finish(Str::limit($words, 300), '.');

        return match (true) {
            $response->status() === 400 => 'DoorDash did not accept the details of this order.'.$words,
            $response->status() === 401 => 'DoorDash did not accept the credentials. Check them on the Integrations page.',
            $response->status() === 403 => 'DoorDash does not allow this with these credentials. Production needs DoorDash’s approval first.'.$words,
            $response->status() === 404 => 'DoorDash doesn’t know this delivery.',
            $response->status() === 409 => 'DoorDash refused this, because the delivery is already further along.'.$words,
            $response->status() === 422 => 'DoorDash can’t deliver this order.'.$words,
            $response->status() === 429 => 'DoorDash had too many requests. Wait a minute and try again.',
            $response->successful() => 'DoorDash sent an answer that could not be used.',
            default => 'DoorDash has a problem right now (error '.$response->status().'). Try again in a few minutes.',
        };
    }

    /** @param  array<string, mixed>  $data */
    private static function theirWords(array $data): ?string
    {
        $words = is_string($data['message'] ?? null) ? [$data['message']] : [];
        foreach (is_array($data['field_errors'] ?? null) ? $data['field_errors'] : [] as $problem) {
            if (is_array($problem) && is_string($problem['error'] ?? null)) {
                $words[] = (is_string($problem['field'] ?? null) ? $problem['field'].': ' : '').$problem['error'];
            }
        }

        return $words === [] ? null : implode(' · ', $words);
    }
}
