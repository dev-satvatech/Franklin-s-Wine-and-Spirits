<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Who unsubscribed a number: staff may only resubscribe the ones an admin unsubscribed. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_subscribers', function (Blueprint $table) {
            $table->string('sms_subscriber_unsubscribed_by', 20)->nullable()->after('sms_subscriber_unsubscribed_at')
                ->comment('App\Enums\SmsUnsubscribeSource; with its time, kept after signing up again');
        });

        // Until now only admins could unsubscribe a number. That no longer counts as the customer withdrawing consent.
        DB::table('sms_subscribers')->where('sms_subscriber_status', 'unsubscribed')
            ->update(['sms_subscriber_unsubscribed_by' => 'admin', 'sms_subscriber_consent' => true]);
    }

    public function down(): void
    {
        Schema::table('sms_subscribers', fn (Blueprint $table) => $table->dropColumn('sms_subscriber_unsubscribed_by'));
    }
};
