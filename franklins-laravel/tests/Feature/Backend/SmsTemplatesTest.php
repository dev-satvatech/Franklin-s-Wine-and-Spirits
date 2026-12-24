<?php

namespace Tests\Feature\Backend;

use App\Models\SmsTemplate;
use App\Models\User;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The SMS templates card and the template list in the Send SMS card. */
class SmsTemplatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        SmsTemplate::query()->delete(); // the ones the migration adds
    }

    private function template(string $title, string $body = 'Text'): SmsTemplate
    {
        return SmsTemplate::create(['sms_template_title' => $title, 'sms_template_body' => $body]);
    }

    /** @param  list<string>  $expected */
    private function assertFound(string $query, array $expected): void
    {
        $list = $this->getJson('/portal/sms-notifications/templates?'.$query)->assertOk()->json('list');
        preg_match_all('/<span class="cell-strong">(.*?)<\/span>/', $list, $found);
        $this->assertSame($expected, $found[1], $query);
    }

    public function test_only_admins_can_use_templates(): void
    {
        $template = $this->template('Sale');
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');

        $this->getJson(route('admin.sms.templates.index'))->assertForbidden();
        $this->postJson(route('admin.sms.templates.store'), ['title' => 'A', 'body' => 'B'])->assertForbidden();
        $this->putJson(route('admin.sms.templates.update', $template), ['title' => 'A', 'body' => 'B'])->assertForbidden();
        $this->deleteJson(route('admin.sms.templates.destroy', $template))->assertForbidden();
        $this->assertSame('Sale', $template->refresh()->sms_template_title);
    }

    public function test_the_page_has_the_card_and_the_choices_as_text(): void
    {
        $this->template('Sale', '20% off <b>"reds"</b>');

        $this->get('/portal/sms-notifications')->assertOk()
            ->assertSeeTextInOrder(['Send SMS', 'SMS Templates', 'Sending history'])
            ->assertSeeText(['SMS templates', 'No template', 'Sale', 'Showing 1–1 of 1 template'])
            ->assertSee('data-body="20% off &lt;b&gt;&quot;reds&quot;&lt;/b&gt;"', false)
            ->assertDontSee('<b>"reds"</b>', false);
        $this->get(route('admin.sms.templates.index'))->assertRedirect(route('admin.sms.index').'#templates');
    }

    public function test_adding_changing_and_deleting(): void
    {
        $answer = $this->postJson(route('admin.sms.templates.store'), ['title' => ' Sale ', 'body' => "Line 1\r\nLine 2"])->assertCreated();
        $template = SmsTemplate::sole();
        $this->assertSame(['Sale', "Line 1\nLine 2"], [$template->sms_template_title, $template->sms_template_body]);
        $this->assertStringContainsString('Sale', $answer->json('list'));
        $this->assertStringContainsString('value="'.$template->getKey().'"', $answer->json('choices'));

        // Its own title is no duplicate.
        $this->putJson(route('admin.sms.templates.update', $template), ['title' => 'Sale', 'body' => 'New'])->assertOk();
        $this->assertSame('New', $template->refresh()->sms_template_body);

        $answer = $this->deleteJson(route('admin.sms.templates.destroy', $template))->assertOk();
        $this->assertModelMissing($template);
        $this->assertStringContainsString('No templates here', $answer->json('list'));
        $this->deleteJson(route('admin.sms.templates.destroy', $template->getKey()))->assertNotFound();
    }

    public function test_the_default_templates_are_short_and_never_replace_staff_templates(): void
    {
        $this->template('Discount: percent off', 'Ours');
        $migration = require database_path('migrations/2026_12_24_180000_add_default_sms_templates.php');
        $migration->up();

        $this->assertDatabaseCount('sms_templates', 10);
        $this->assertSame('Ours', SmsTemplate::firstWhere('sms_template_title', 'Discount: percent off')->sms_template_body);
        foreach (SmsTemplate::where('sms_template_body', '!=', 'Ours')->get() as $template) {
            $this->assertLessThanOrEqual(160, strlen($template->sms_template_body."\n".SmsSender::OPT_OUT), $template->sms_template_title);
            $this->assertNotEmpty(SmsSender::blanks($template->sms_template_body), $template->sms_template_title);
        }

        $migration->down();
        $this->assertSame('Ours', SmsTemplate::sole()->sms_template_body);
    }

    public function test_a_message_with_blanks_is_not_sent(): void
    {
        $send = fn (string $body) => $this->postJson(route('admin.sms.messages.store'), ['recipients' => 'all', 'body' => $body]);

        $send('Save [PERCENT] until [DATE]')->assertJsonPath('errors.body.0', 'Fill in [PERCENT], [DATE] first.');
        $send('Save 20% [reds only] until Sunday')->assertJsonMissingValidationErrors('body');
        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_bad_values_are_refused(): void
    {
        $this->template('Sale');
        $send = fn (array $data) => $this->postJson(route('admin.sms.templates.store'), $data);

        $send(['title' => ' ', 'body' => ''])->assertOnlyJsonValidationErrors(['title', 'body']);
        $send(['title' => 'Sale', 'body' => 'x'])->assertJsonPath('errors.title.0', 'Another template already has this title.');
        $send(['title' => str_repeat('a', 101), 'body' => str_repeat('a', 1001)])->assertOnlyJsonValidationErrors(['title', 'body']);
        $send(['title' => 'Lines', 'body' => str_repeat("a\r\n", 500)])->assertCreated();
        $this->assertDatabaseCount('sms_templates', 2);
    }

    public function test_search_filters_and_sorting(): void
    {
        $this->travel(-10)->days();
        $this->template('Beer', 'Craft week');
        $this->travelBack();
        $this->template('Wine', 'Save 20% on reds');
        $this->travel(1)->minutes();
        $this->template('Hours', 'Open on craft day');

        $this->assertFound('', ['Hours', 'Wine', 'Beer']);
        $this->assertFound('sort=title', ['Beer', 'Hours', 'Wine']);
        $this->assertFound('q=CRAFT', ['Hours', 'Beer']);
        $this->assertFound('q=20%25', ['Wine']);
        $this->assertFound('q=_', []);
        $this->assertFound('changed=7d&q=craft', ['Hours']);
        $this->assertFound('q[]=x&changed=nonsense&sort=nonsense', ['Hours', 'Wine', 'Beer']);
    }

    public function test_pages_keep_the_filters_and_an_emptied_page_shows_the_last_one(): void
    {
        for ($i = 10; $i < 21; $i++) {
            $this->template("Sale {$i}");
        }

        $list = $this->getJson('/portal/sms-notifications/templates?q=sale&sort=title')->json('list');
        $this->assertStringContainsString('Showing 1–10 of 11 templates', $list);
        $this->assertStringContainsString('/portal/sms-notifications/templates?q=sale&amp;sort=title&amp;page=2', $list);
        // The subscribers list's page number on the same page is not this list's.
        $this->get('/portal/sms-notifications?status=subscribed&page=2')->assertDontSee('templates?status=', false)->assertSeeText('Showing 1–10 of 11 templates');
        $this->assertStringContainsString('Showing 11–11 of 11 templates', $this->getJson('/portal/sms-notifications/templates?page=2')->json('list'));

        $last = SmsTemplate::where('sms_template_title', 'Sale 20')->sole();
        $answer = $this->deleteJson(route('admin.sms.templates.destroy', $last).'?q=sale&sort=title&page=2')->assertOk();
        $this->assertStringContainsString('Showing 1–10 of 10 templates', $answer->json('list'));
    }
}
