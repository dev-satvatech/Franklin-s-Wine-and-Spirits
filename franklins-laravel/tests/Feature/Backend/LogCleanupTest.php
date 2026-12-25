<?php

namespace Tests\Feature\Backend;

use App\Enums\LoginMethod;
use App\Enums\LoginPortal;
use App\Models\LoginLog;
use App\Models\User;
use App\Services\Settings\LogCleanup;
use App\Services\Settings\OptionService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The "Automatic Log Cleanup" card on the Storeback Setting page (P371). */
class LogCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-23 18:00:00'); // Wednesday noon in the store
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function log(string $when): void
    {
        $log = new LoginLog(['login_log_email' => 'sam@example.com', 'login_log_portal' => LoginPortal::Website, 'login_log_method' => LoginMethod::Password, 'login_log_successful' => true]);
        $log->login_log_created_at = $when;
        $log->save();
    }

    /** Whether the scheduler would run the cleanup at this moment (UTC). */
    private function runsAt(string $utc): bool
    {
        $this->travelTo($utc);
        $event = collect(app(Schedule::class)->events())->sole(fn ($e) => str_contains((string) $e->command, 'login-logs:clean'));

        return $event->isDue($this->app) && $event->filtersPass($this->app);
    }

    public function test_the_card_comes_after_the_cache_card_and_shows_the_schedule(): void
    {
        $this->log('2026-12-01 12:00:00');

        $this->get('/portal/storeback/setting')->assertOk()
            ->assertSeeInOrder(['id="media-title"', 'id="cache-title"', 'id="logs-title"', 'Automatic Log Cleanup', 'value="03:30"', 'Dec 24, 2026, 3:30 AM', 'Not yet', 'Flush Logs'], false);
    }

    public function test_only_admins_can_change_the_schedule_or_flush(): void
    {
        $this->log('2026-12-01 12:00:00');
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');

        $this->putJson('/portal/settings/logs', ['frequency' => 'weekly', 'time' => '05:00', 'days' => 30])->assertForbidden();
        $this->deleteJson('/portal/settings/logs')->assertForbidden();

        $this->assertSame(1, LoginLog::count());
        $this->assertSame('daily', app(LogCleanup::class)->frequency());
    }

    /** @return array<string, array{0: string, 1: string, 2: list<string>, 3: list<string>}> frequency, time, runs at, does not run at (UTC) */
    public static function schedules(): array
    {
        return [
            'daily' => ['daily', '14:15', ['2026-12-23 20:15:00', '2026-12-24 20:15:30', '2027-07-01 19:15:00'], ['2026-12-23 20:14:00', '2026-12-23 20:16:00', '2026-12-23 09:30:00']],
            'weekly' => ['weekly', '05:00', ['2026-12-27 11:00:00'], ['2026-12-26 11:00:00', '2026-12-28 11:00:00']],
            // 11 PM on the 1st in the store is already the 2nd in UTC.
            'monthly' => ['monthly', '23:00', ['2027-01-02 05:00:00'], ['2027-01-01 05:00:00', '2027-01-03 05:00:00']],
        ];
    }

    /**
     * @param  list<string>  $runs
     * @param  list<string>  $rests
     */
    #[DataProvider('schedules')]
    public function test_the_scheduler_follows_the_saved_schedule_in_store_time(string $frequency, string $time, array $runs, array $rests): void
    {
        $this->putJson('/portal/settings/logs', ['frequency' => $frequency, 'time' => $time, 'days' => 365])->assertOk()->assertJson(['message' => 'Log cleanup saved.']);

        foreach ($runs as $moment) {
            $this->assertTrue($this->runsAt($moment), $moment);
        }
        foreach ($rests as $moment) {
            $this->assertFalse($this->runsAt($moment), $moment);
        }
    }

    public function test_without_a_saved_schedule_it_runs_daily_at_half_past_three(): void
    {
        $this->assertTrue($this->runsAt('2026-12-24 09:30:00'));
        $this->assertFalse($this->runsAt('2026-12-24 09:31:00'));

        app(OptionService::class)->set(LogCleanup::TIME, 'later');
        app(OptionService::class)->set(LogCleanup::FREQUENCY, ['x']);
        $this->assertTrue($this->runsAt('2026-12-25 09:30:00'));
    }

    public function test_a_wrong_schedule_is_refused(): void
    {
        $this->putJson('/portal/settings/logs', ['frequency' => 'hourly', 'time' => '25:00'])->assertJsonValidationErrors(['frequency', 'time']);
        $this->putJson('/portal/settings/logs', [])->assertJsonValidationErrors(['frequency', 'time', 'days']);

        foreach (['0', '-5', '3651', '30.5', 'x', ''] as $days) {
            $this->putJson('/portal/settings/logs', ['frequency' => 'daily', 'time' => '03:30', 'days' => $days])->assertJsonValidationErrors(['days']);
        }
        $this->assertSame(365, app(LogCleanup::class)->days());
    }

    public function test_the_cleanup_deletes_logs_older_than_the_saved_days(): void
    {
        $this->log('2026-11-23 17:59:00');
        $this->log('2026-11-23 18:01:00');

        $this->putJson('/portal/settings/logs', ['frequency' => 'daily', 'time' => '03:30', 'days' => '30'])->assertOk();
        $this->assertSame(2, LoginLog::count(), 'Saving alone deletes nothing.');
        $this->get('/portal/storeback/setting')->assertSee('older than 30 days');
        $this->get('/portal/login-logs')->assertSee('Deleted automatically after 30 days.');

        $this->artisan('login-logs:clean')->assertSuccessful();
        $this->assertSame('18:01', LoginLog::sole()->login_log_created_at->format('H:i'));
    }

    public function test_a_broken_number_of_days_counts_as_365(): void
    {
        foreach ([0, -1, 'soon', [3], null] as $broken) {
            app(OptionService::class)->set(LogCleanup::DAYS, $broken);
            $this->assertSame(365, app(LogCleanup::class)->days());
        }
    }

    public function test_the_cleanup_keeps_365_days_by_default_and_is_shown_on_the_card(): void
    {
        $this->log('2025-12-20 12:00:00');
        $this->log('2026-01-05 12:00:00');

        $this->artisan('login-logs:clean')->assertSuccessful();

        $this->assertSame('2026-01-05', LoginLog::sole()->login_log_created_at->format('Y-m-d'));
        $this->get('/portal/storeback/setting')->assertSee('Dec 23, 2026, 12:00 PM, 1 deleted');
    }

    public function test_flush_logs_deletes_all_of_them(): void
    {
        $this->log('2025-01-01 12:00:00');
        $this->log('2026-12-23 17:59:00');

        $this->deleteJson('/portal/settings/logs')->assertOk()->assertJson(['message' => '2 logs deleted.']);

        $this->assertSame(0, LoginLog::count());
        $this->delete('/portal/settings/logs')->assertRedirect('/portal/storeback/setting')->assertSessionHas('status', '0 logs deleted.');
    }
}
