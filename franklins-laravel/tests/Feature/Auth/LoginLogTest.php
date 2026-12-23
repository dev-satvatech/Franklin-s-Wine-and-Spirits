<?php

namespace Tests\Feature\Auth;

use App\Enums\LoginFailure;
use App\Enums\LoginMethod;
use App\Enums\LoginPortal;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** What is written to the login logs, and when it is deleted. The page is in Backend\LoginLogsPageTest. */
class LoginLogTest extends TestCase
{
    use RefreshDatabase;

    private const AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/143.0.0.0 Safari/537.36';

    private function signIn(string $path, string $email, string $password = 'password', array $more = [])
    {
        return $this->withHeader('User-Agent', self::AGENT)->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->post($path, ['email' => $email, 'password' => $password, ...$more]);
    }

    private function last(): LoginLog
    {
        return LoginLog::orderByDesc('login_log_id')->firstOrFail();
    }

    public function test_a_website_sign_in_is_logged_with_its_details(): void
    {
        $user = User::factory()->create(['email' => 'sam@example.com']);

        $this->signIn('/login', ' Sam@Example.com ')->assertRedirect('/account');

        $log = LoginLog::sole();
        $this->assertSame([$user->id, 'sam@example.com', '203.0.113.7', self::AGENT],
            [$log->user_id, $log->login_log_email, $log->login_log_ip, $log->login_log_user_agent]);
        $this->assertSame([LoginPortal::Website, LoginMethod::Password, true, null],
            [$log->login_log_portal, $log->login_log_method, $log->login_log_successful, $log->login_log_failure]);
        $this->assertEqualsWithDelta(now()->timestamp, $log->login_log_created_at->timestamp, 5);
    }

    public function test_a_portal_sign_in_is_logged_as_the_staff_portal(): void
    {
        $user = User::factory()->shopManager()->create(['email' => 'manager@example.com']);

        $this->signIn('/portal/login', 'manager@example.com')->assertRedirect('/portal/dashboard');

        $log = LoginLog::sole();
        $this->assertSame([$user->id, LoginPortal::Staff, true], [$log->user_id, $log->login_log_portal, $log->login_log_successful]);
    }

    public function test_failed_sign_ins_are_logged_with_the_reason(): void
    {
        $sam = User::factory()->create(['email' => 'sam@example.com']);
        $blocked = User::factory()->create(['email' => 'blocked@example.com']);
        $blocked->forceFill(['user_blocked_at' => now()])->save();
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);

        foreach ([
            ['/login', 'sam@example.com', 'wrong', $sam->id, LoginFailure::WrongPassword],
            ['/login', 'nobody@example.com', 'password', null, LoginFailure::UnknownEmail],
            ['/login', 'blocked@example.com', 'password', $blocked->id, LoginFailure::Blocked],
            ['/login', 'blocked@example.com', 'wrong', $blocked->id, LoginFailure::WrongPassword],
            ['/portal/login', 'admin@example.com', 'wrong', $admin->id, LoginFailure::WrongPassword],
            ['/portal/login', 'sam@example.com', 'password', $sam->id, LoginFailure::NotStaff],
            ['/portal/login', 'nobody@example.com', 'password', null, LoginFailure::UnknownEmail],
        ] as [$path, $email, $password, $userId, $reason]) {
            $this->signIn($path, $email, $password)->assertSessionHasErrors('email');
            $log = $this->last();
            $this->assertSame([$userId, $email, false, $reason, $path === '/login' ? LoginPortal::Website : LoginPortal::Staff],
                [$log->user_id, $log->login_log_email, $log->login_log_successful, $log->login_log_failure, $log->login_log_portal]);
        }
        $this->assertSame(7, LoginLog::count());

        // A form that isn't filled in is not a sign-in attempt.
        $this->signIn('/login', '', '')->assertSessionHasErrors(['email', 'password']);
        $this->assertSame(7, LoginLog::count());
    }

    public function test_a_paused_sign_in_is_logged_once_a_minute(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);

        for ($i = 0; $i < 9; $i++) {
            $this->signIn('/login', 'sam@example.com', 'wrong');
        }

        $this->assertSame(5, LoginLog::where('login_log_failure', LoginFailure::WrongPassword)->count());
        $this->assertSame(1, LoginLog::where('login_log_failure', LoginFailure::Paused)->count());
    }

    public function test_the_password_is_never_in_the_logs(): void
    {
        User::factory()->create(['email' => 'sam@example.com', 'password' => 'Lebanon-Road-3961']);

        $this->signIn('/login', 'sam@example.com', 'Lebanon-Road-3962');
        $this->signIn('/login', 'sam@example.com', 'Lebanon-Road-3961');

        $this->assertSame(2, LoginLog::count());
        $this->assertStringNotContainsString('Lebanon-Road', DB::table('login_logs')->get()->toJson());
        $this->assertSame([], array_filter(Schema::getColumnListing('login_logs'), fn (string $column) => str_contains($column, 'password')));
    }

    public function test_being_kept_signed_in_is_logged_once(): void
    {
        $user = User::factory()->create(['email' => 'sam@example.com']);
        $cookie = Auth::guard('web')->getRecallerName();
        $value = $this->signIn('/login', 'sam@example.com', more: ['remember' => '1'])->getCookie($cookie)->getValue();
        $this->assertSame(1, LoginLog::count());

        // Later, with a new session: only the cookie is left.
        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($cookie, $value)->get('/account')->assertOk();
        $log = $this->last();
        $this->assertSame([2, $user->id, LoginMethod::Remembered, LoginPortal::Website], [LoginLog::count(), $log->user_id, $log->login_log_method, $log->login_log_portal]);
        // The next page is the same visit.
        $this->get('/account')->assertOk();
        $this->assertSame(2, LoginLog::count());
    }

    public function test_signing_up_is_logged_as_a_new_account(): void
    {
        $this->postJson('/register', [
            'first_name' => 'Sam', 'last_name' => 'Hill', 'email' => 'sam@example.com', 'dob_month' => '5', 'dob_day' => '1', 'dob_year' => '1990',
            'password' => 'Lebanon-Road-3961', 'password_confirmation' => 'Lebanon-Road-3961',
        ])->assertCreated();

        $log = LoginLog::sole();
        $this->assertSame([User::sole()->id, LoginMethod::SignUp, true], [$log->user_id, $log->login_log_method, $log->login_log_successful]);
    }

    public function test_a_log_that_cannot_be_written_does_not_stop_the_sign_in(): void
    {
        Exceptions::fake();
        $user = User::factory()->create(['email' => 'sam@example.com']);
        Schema::drop('login_logs');

        $this->signIn('/login', 'sam@example.com')->assertRedirect('/account');

        $this->assertAuthenticatedAs($user);
        Exceptions::assertReportedCount(1);
    }

    public function test_a_long_or_broken_browser_text_is_still_logged(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);

        $this->withHeader('User-Agent', "\xC3\x28".str_repeat('é', 900))->post('/login', ['email' => 'sam@example.com', 'password' => 'password']);

        $agent = LoginLog::sole()->login_log_user_agent;
        $this->assertSame(500, mb_strlen($agent));
        $this->assertTrue(mb_check_encoding($agent, 'UTF-8'));
    }

    public function test_logs_older_than_a_year_are_deleted_every_day(): void
    {
        $add = fn ($when) => tap(new LoginLog(['login_log_email' => 'sam@example.com', 'login_log_portal' => LoginPortal::Website,
            'login_log_method' => LoginMethod::Password, 'login_log_successful' => true]), function (LoginLog $log) use ($when) {
                $log->login_log_created_at = $when;
                $log->save();
            });
        $add(now()->subYear()->subMinute());
        $kept = $add(now()->subYear()->addMinute());

        // Run what the scheduler would run.
        $this->artisan('model:prune', ['--model' => LoginLog::class])->assertSuccessful();
        $this->assertSame([$kept->getKey()], LoginLog::pluck('login_log_id')->all());

        $this->artisan('schedule:list')->expectsOutputToContain('model:prune')->assertSuccessful();
    }
}
