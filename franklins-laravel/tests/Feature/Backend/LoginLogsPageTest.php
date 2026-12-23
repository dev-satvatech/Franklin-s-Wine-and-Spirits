<?php

namespace Tests\Feature\Backend;

use App\Enums\LoginFailure;
use App\Enums\LoginMethod;
use App\Enums\LoginPortal;
use App\Models\LoginLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Admin Panel's login logs. What gets logged is in Auth\LoginLogTest. */
class LoginLogsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $sam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', config('store.timezone')));
        $this->sam = User::factory()->create(['user_first_name' => 'Sam', 'user_last_name' => 'Hill', 'email' => 'sam@example.com']);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function log(array $data = [], ?string $storeTime = null): LoginLog
    {
        $log = new LoginLog($data + ['login_log_email' => 'nobody@example.com', 'login_log_portal' => LoginPortal::Website,
            'login_log_method' => LoginMethod::Password, 'login_log_successful' => true, 'login_log_ip' => '203.0.113.7']);
        $log->login_log_created_at = $storeTime ? CarbonImmutable::parse($storeTime, config('store.timezone'))->utc() : now();
        $log->save();

        return $log;
    }

    /** @return list<int> */
    private function found(string $query): array
    {
        return $this->get('/portal/login-logs?'.$query)->assertOk()->viewData('logs')->pluck('id')->sort()->values()->all();
    }

    public function test_only_admins_can_open_it(): void
    {
        $this->get('/portal/dashboard')->assertSee('/portal/login-logs"', false);
        $log = $this->log();

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get('/portal/login-logs')->assertForbidden();
        $this->deleteJson('/portal/login-logs', ['logs' => [$log->getKey()]])->assertForbidden();
        $this->get('/portal/dashboard')->assertDontSee('/portal/login-logs"', false);
        $this->assertModelExists($log);

        auth('admin')->logout();
        $this->get('/portal/login-logs')->assertRedirect('/portal/login');
    }

    public function test_a_row_shows_the_details_as_text(): void
    {
        $this->log(['user_id' => $this->sam->id, 'login_log_email' => 'sam@example.com', 'login_log_successful' => false,
            'login_log_failure' => LoginFailure::WrongPassword, 'login_log_user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/143.0.0.0 <script>alert(1)</script>'], '2026-12-22 21:05:07');

        $this->get('/portal/login-logs')->assertOk()
            ->assertSeeText(['Dec 22, 2026', '9:05:07 PM', 'Sam Hill', 'sam@example.com', 'ID '.$this->sam->id, 'Failed', 'Wrong password',
                'Website', 'Email and password', '203.0.113.7', 'Chrome 143', 'Windows · Computer', 'Showing 1–1 of 1 login'])
            ->assertSee(route('admin.customers.show', $this->sam), false)
            ->assertDontSee('<script>alert(1)', false);
    }

    public function test_search_by_name_email_id_and_ip_address(): void
    {
        $sam = $this->log(['user_id' => $this->sam->id, 'login_log_email' => 'sam@example.com', 'login_log_ip' => '198.51.100.20'])->getKey();
        $other = $this->log(['login_log_email' => 'other_1@example.com'])->getKey();

        foreach (['hill sam', 'SAM@example', '#'.$this->sam->id, '198.51.100'] as $search) {
            $this->assertSame([$sam], $this->found('q='.urlencode($search)), $search);
        }
        $this->assertSame([$other], $this->found('q=other_1'));
        $this->assertSame([], $this->found('q=%25'));
        $this->assertCount(2, $this->found('q[]=x&status=nonsense&portal=nonsense&date=nonsense'));
    }

    public function test_filters_work_alone_and_together(): void
    {
        $a = $this->log([], '2026-12-23 00:30')->getKey();
        $b = $this->log(['login_log_successful' => false, 'login_log_failure' => LoginFailure::UnknownEmail], '2026-12-22 23:30')->getKey();
        $c = $this->log(['login_log_portal' => LoginPortal::Staff], '2026-11-01 12:00')->getKey();

        $this->assertSame([$a, $c], $this->found('status=success'));
        $this->assertSame([$b], $this->found('status=failed'));
        $this->assertSame([$c], $this->found('portal=staff'));
        $this->assertSame([$a], $this->found('date=today'));
        $this->assertSame([$b], $this->found('date=yesterday'));
        $this->assertSame([$c], $this->found('date=custom&from=2026-11-01&to=2026-11-01'));
        $this->assertSame([$a, $b], $this->found('date=custom&from=2026-12-22&to=nonsense'));
        $this->assertSame([], $this->found('status=failed&portal=staff'));
        $this->assertSame([$b], $this->found('status=failed&portal=website&date=7d&q=nobody'));
        $this->get('/portal/login-logs?status=failed&portal=staff')->assertSeeText('No logins here');
    }

    public function test_the_script_gets_the_list_and_pages_keep_the_filters(): void
    {
        for ($i = 0; $i < 26; $i++) {
            $this->log();
        }

        $list = $this->getJson('/portal/login-logs?status=success')->assertOk()->json('list');

        $this->assertStringContainsString('Showing 1–25 of 26 logins', $list);
        $this->assertStringContainsString('/portal/login-logs?status=success&amp;page=2', $list);
        $this->assertStringNotContainsString('<!DOCTYPE', $list);
    }

    public function test_deleting_the_ticked_logs_gives_the_same_list_without_them(): void
    {
        [$first, $second] = [$this->log(['login_log_email' => 'first@example.com']), $this->log(['login_log_email' => 'second@example.com'])];

        $answer = $this->deleteJson('/portal/login-logs?status=success', ['logs' => [$first->getKey()]])->assertOk()
            ->assertJsonPath('message', '1 log deleted')->json();

        $this->assertModelMissing($first);
        $this->assertModelExists($second);
        $this->assertStringContainsString('second@example.com', $answer['list']);
        $this->assertStringNotContainsString('first@example.com', $answer['list']);

        $this->deleteJson('/portal/login-logs')->assertUnprocessable()->assertJsonPath('message', 'Select at least one log.');
        $this->deleteJson('/portal/login-logs', ['logs' => ['all']])->assertUnprocessable();
        $this->deleteJson('/portal/login-logs', ['logs' => range(1, 26)])->assertUnprocessable();
    }
}
