<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Starting templates for marketing texts (owner request 2026-12-24). Words in [BRACKETS] are blanks for staff: a message
 * that still has one can't be sent. Added once, so a template that staff change or delete stays that way.
 */
return new class extends Migration
{
    private const TEMPLATES = [
        'Promotion: new arrivals' => 'New arrivals are here! Come see [PRODUCT] and more in store or online. 21+ only.',
        'Promotion: featured product' => 'Our pick this week is [PRODUCT] for [PRICE], while supplies last. 21+ only.',
        'Special offer: limited time' => 'Special offer! Get [OFFER] on [PRODUCT] until [DATE]. 21+ only.',
        'Special offer: this weekend' => 'This weekend only: [OFFER] on [PRODUCT]. Ends Sunday. 21+ only.',
        'Discount: percent off' => 'Save [PERCENT] on [PRODUCT] until [DATE]. 21+ only.',
        'Discount: coupon code' => 'Use code [CODE] at checkout for [DISCOUNT] off. Valid until [DATE]. 21+ only.',
        'Seasonal sale: holiday' => 'Our [HOLIDAY] sale is on! Enjoy [OFFER] until [DATE]. 21+ only.',
        'Seasonal sale: new season' => '[SEASON] is here! Stock up on [PRODUCT] with [OFFER] until [DATE]. 21+ only.',
        'Campaign: event invitation' => 'You are invited to [EVENT] on [DATE] at [TIME]. We hope to see you there! 21+ only.',
        'Campaign: we miss you' => 'It has been a while! Come back and enjoy [OFFER] until [DATE]. 21+ only.',
    ];

    public function up(): void
    {
        // Titles are unique: a template that staff already made with the same title is kept.
        DB::table('sms_templates')->insertOrIgnore(array_map(fn (string $title, string $text) => [
            'sms_template_title' => $title,
            'sms_template_body' => $this->body($text),
            'sms_template_created_at' => now(),
            'sms_template_updated_at' => now(),
        ], array_keys(self::TEMPLATES), self::TEMPLATES));
    }

    /** Leaves templates that staff changed. */
    public function down(): void
    {
        foreach (self::TEMPLATES as $title => $text) {
            DB::table('sms_templates')->where(['sms_template_title' => $title, 'sms_template_body' => $this->body($text)])->delete();
        }
    }

    private function body(string $text): string
    {
        return "Franklin's Wine and Spirits: ".$text;
    }
};
