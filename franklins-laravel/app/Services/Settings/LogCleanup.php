<?php

namespace App\Services\Settings;

use App\Models\LoginLog;
use Carbon\CarbonImmutable;
use Cron\CronExpression;

/**
 * When login logs past their keeping time are deleted, and the last time that happened: the "Automatic Log Cleanup"
 * card on the Admin Panel's Settings page. How long logs are kept is not a setting: LoginLog::prunable() decides.
 */
class LogCleanup
{
    public const FREQUENCY = 'log_cleanup_frequency';

    public const TIME = 'log_cleanup_time';

    /** {"at": time in UTC, "deleted": how many}, written after each automatic cleanup */
    public const LAST_RUN = 'log_cleanup_last_run';

    /** Options with their own card on the Settings page, so they are not listed with the others. */
    public const KEYS = [self::FREQUENCY, self::TIME, self::LAST_RUN];

    public const DEFAULT_FREQUENCY = 'daily';

    public const DEFAULT_TIME = '03:30';

    /** The choices, with the last part of their cron expression. */
    public const FREQUENCIES = [
        'daily' => ['label' => 'Every day', 'days' => '* * *'],
        'weekly' => ['label' => 'Every Sunday', 'days' => '* * 0'],
        'monthly' => ['label' => 'On the 1st of every month', 'days' => '1 * *'],
    ];

    public function __construct(private readonly OptionService $options) {}

    public function frequency(): string
    {
        $saved = $this->options->get(self::FREQUENCY);

        return is_string($saved) && isset(self::FREQUENCIES[$saved]) ? $saved : self::DEFAULT_FREQUENCY;
    }

    /** "03:30", in the store's time zone */
    public function time(): string
    {
        $saved = $this->options->get(self::TIME);

        return is_string($saved) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $saved) ? $saved : self::DEFAULT_TIME;
    }

    public function setSchedule(string $frequency, string $time): void
    {
        $this->options->set(self::FREQUENCY, $frequency);
        $this->options->set(self::TIME, $time);
    }

    /** Asked by the scheduler every minute, so a change counts from the next minute on. */
    public function isDue(): bool
    {
        return $this->cron()->isDue(now(), $this->timezone());
    }

    public function nextRun(): CarbonImmutable
    {
        return CarbonImmutable::instance($this->cron()->getNextRunDate(now(), timeZone: $this->timezone()));
    }

    /** @return array{at: CarbonImmutable, deleted: int}|null */
    public function lastRun(): ?array
    {
        $saved = $this->options->get(self::LAST_RUN);
        $at = is_array($saved) && is_string($saved['at'] ?? null) ? rescue(fn () => CarbonImmutable::parse($saved['at'], 'UTC'), report: false) : null;

        return $at ? ['at' => $at->setTimezone($this->timezone()), 'deleted' => (int) ($saved['deleted'] ?? 0)] : null;
    }

    /** The automatic cleanup: only logs past their keeping time. */
    public function clean(): int
    {
        $deleted = (new LoginLog)->pruneAll();
        $this->options->set(self::LAST_RUN, ['at' => now()->utc()->toDateTimeString(), 'deleted' => $deleted]);

        return $deleted;
    }

    /** "Flush Logs": every login log, new ones too. */
    public function flush(): int
    {
        return LoginLog::query()->delete();
    }

    public function count(): int
    {
        return LoginLog::count();
    }

    private function cron(): CronExpression
    {
        [$hour, $minute] = array_map(intval(...), explode(':', $this->time()));

        return new CronExpression("{$minute} {$hour} ".self::FREQUENCIES[$this->frequency()]['days']);
    }

    private function timezone(): string
    {
        return (string) config('store.timezone');
    }
}
