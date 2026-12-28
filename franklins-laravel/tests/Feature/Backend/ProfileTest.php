<?php

namespace Tests\Feature\Backend;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** My Profile and the menu in the top bar of the Admin Panel. */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private const DETAILS = ['first_name' => 'Nadia', 'last_name' => 'Frost', 'phone' => '615-555-0142', 'dob' => '1990-04-09'];

    public function test_the_top_bar_shows_who_is_signed_in_with_a_menu(): void
    {
        $this->signIn(Role::SHOP_MANAGER);

        $html = $this->get('/portal/dashboard')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<header class="topbar">.*?</header>#s', $html, $bar));
        $this->assertStringContainsString('<span class="user__name">Morgan Reed</span>', $bar[0]);
        $this->assertStringContainsString('<span class="user__role">Shop manager</span>', $bar[0]);
        $this->assertMatchesRegularExpression('#href="[^"]*/portal/profile".*My Profile</a>.*action="[^"]*/portal/logout".*Logout</button>#s', $bar[0]);
        $this->assertSame(1, substr_count($html, '/portal/logout"')); // no longer in the side menu too
    }

    public function test_every_staff_role_changes_its_own_details(): void
    {
        foreach ([Role::SUPER_ADMIN, Role::ADMIN, Role::SHOP_MANAGER, Role::STAFF] as $role) {
            $me = $this->signIn($role, ['user_phone' => '+16155550101', 'user_phone_verified_at' => now()]);
            $other = User::factory()->create();

            $this->get('/portal/profile')->assertOk()->assertSee('value="Morgan"', false)->assertSee($me->email);
            $response = $this->putJson('/portal/profile', self::DETAILS + ['id' => $other->id, 'email' => 'new@example.com', 'roles' => ['super_admin'], 'user_blocked_at' => now()])->assertOk();

            $this->assertStringContainsString('Nadia Frost', $response->json('parts.user-menu'));
            $me->refresh();
            $this->assertSame(['Nadia', 'Frost', '615-555-0142', '1990-04-09'], [$me->user_first_name, $me->user_last_name, $me->user_phone, $me->user_dob->format('Y-m-d')]);
            $this->assertNull($me->user_phone_verified_at);
            $this->assertNotSame('new@example.com', $me->email);
            $this->assertEqualsCanonicalizing([Role::CUSTOMER, $role], $me->roles->pluck('name')->all());
            $this->assertNotSame('Nadia', $other->refresh()->user_first_name);
        }
        $this->put('/portal/profile', self::DETAILS)->assertRedirect('/portal/profile')->assertSessionHas('status');
    }

    /** @return array<string, array{string, mixed}> */
    public static function mistakes(): array
    {
        return [
            'no first name' => ['first_name', ''], 'no last name' => ['last_name', ''], 'phone' => ['phone', 'call me'],
            'no date' => ['dob', ''], 'not a date' => ['dob', '1990-02-31'], 'too long ago' => ['dob', '1890-01-01'], 'a list' => ['dob', ['1990-04-09']],
            'under 21' => ['dob', '2015-01-01'],
        ];
    }

    #[DataProvider('mistakes')]
    public function test_mistakes_are_refused(string $field, mixed $value): void
    {
        $me = $this->signIn(Role::STAFF, ['user_dob' => '1984-03-12']);

        $this->putJson('/portal/profile', [$field => $value] + self::DETAILS)->assertJsonValidationErrors($field);
        $this->assertSame('Morgan', $me->refresh()->user_first_name);
    }

    public function test_an_account_without_a_date_of_birth_can_be_saved_without_one(): void
    {
        $me = $this->signIn(Role::STAFF);
        $this->putJson('/portal/profile', ['dob' => '', 'phone' => ''] + self::DETAILS)->assertOk();
        $this->assertSame(['Nadia', null, null], [$me->refresh()->user_first_name, $me->user_dob, $me->user_phone]);
    }

    public function test_a_new_password_needs_the_current_one_and_signs_out(): void
    {
        $me = $this->signIn(Role::STAFF);
        $new = ['new_password' => 'copper-lantern-42', 'new_password_confirmation' => 'copper-lantern-42'];

        $this->putJson('/portal/profile/password', $new + ['current_password' => 'wrong'])->assertJsonValidationErrors(['current_password' => 'Your current password is not right.']);
        $this->putJson('/portal/profile/password', ['new_password_confirmation' => 'other'] + $new + ['current_password' => 'password'])->assertJsonValidationErrors('new_password');
        $this->putJson('/portal/profile/password', ['current_password' => 'password', 'new_password' => 'password', 'new_password_confirmation' => 'password'])->assertJsonValidationErrors('new_password');
        $this->assertTrue(Hash::check('password', $me->refresh()->password));

        $this->putJson('/portal/profile/password', $new + ['current_password' => 'password'])->assertOk()->assertJsonPath('redirect', route('admin.login'));
        $this->assertGuest('admin');
        $this->assertTrue(Hash::check('copper-lantern-42', $me->refresh()->password));
        $this->get('/portal/login')->assertOk()->assertSee('Your password is changed');
    }

    public function test_only_staff_reach_it(): void
    {
        $this->get('/portal/profile')->assertRedirect('/portal/login');
        $this->actingAs(User::factory()->create(), 'admin')->get('/portal/profile')->assertRedirect('/portal/login');
        $this->actingAs(User::factory()->create(), 'admin')->put('/portal/profile', self::DETAILS)->assertRedirect('/portal/login');
    }

    /** @param  array<string, mixed>  $values */
    private function signIn(string $role, array $values = []): User
    {
        $user = User::factory()->withRole($role)->create($values + ['user_first_name' => 'Morgan', 'user_last_name' => 'Reed'])->fresh();
        $this->actingAs($user, 'admin');

        return $user;
    }
}
