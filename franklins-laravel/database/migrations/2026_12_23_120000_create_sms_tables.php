<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Sign-ups from the home page's "Get discounts by text" form, and the messages admins sent to them. See docs/sms.md. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_subscribers', function (Blueprint $table) {
            $table->id('sms_subscriber_id');
            $table->foreignId('user_id')->nullable()->comment('the customer, when signed in')->constrained('users', 'id')->nullOnDelete();
            $table->string('sms_subscriber_phone', 20)->unique()->comment('+16155550100');
            $table->string('sms_subscriber_status', 20)->index()->comment('App\Enums\SmsSubscriberStatus');
            $table->timestamp('sms_subscriber_subscribed_at')->nullable()->index()->comment('the latest sign-up');
            $table->timestamp('sms_subscriber_unsubscribed_at')->nullable();
            $table->boolean('sms_subscriber_consent')->comment('false once withdrawn');
            $table->timestamp('sms_subscriber_consent_at')->nullable()->comment('when it was given');
            $table->text('sms_subscriber_consent_text')->comment('the wording agreed to');
            $table->string('sms_subscriber_ip', 45)->nullable()->comment('IPv4 or IPv6');
            $table->string('sms_subscriber_user_agent', 500)->nullable()->comment('what the browser says it is');
            $table->timestamp('sms_subscriber_created_at')->nullable();
            $table->timestamp('sms_subscriber_updated_at')->nullable();
        });

        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id('sms_message_id');
            $table->foreignId('user_id')->nullable()->comment('the admin who sent it')->constrained('users', 'id')->nullOnDelete();
            $table->string('sms_message_provider', 50);
            $table->string('sms_message_subject', 100)->nullable();
            $table->text('sms_message_body')->comment('as sent, with the opt-out line');
            $table->timestamp('sms_message_created_at')->nullable();
        });

        Schema::create('sms_message_recipients', function (Blueprint $table) {
            $table->id('sms_message_recipient_id');
            $table->foreignId('sms_message_id')->constrained('sms_messages', 'sms_message_id')->cascadeOnDelete();
            $table->foreignId('sms_subscriber_id')->nullable()->constrained('sms_subscribers', 'sms_subscriber_id')->nullOnDelete();
            $table->string('sms_message_recipient_phone', 20);
            $table->string('sms_message_recipient_status', 20)->comment('App\Enums\SmsRecipientStatus');
            $table->string('sms_message_recipient_provider_id')->nullable()->index()->comment('the provider\'s ID, to match delivery reports');
            $table->string('sms_message_recipient_error', 500)->nullable();
            $table->timestamp('sms_message_recipient_created_at')->nullable();
            $table->timestamp('sms_message_recipient_updated_at')->nullable();

            $table->unique(['sms_message_id', 'sms_message_recipient_phone'], 'sms_message_recipients_once');
            $table->index(['sms_message_id', 'sms_message_recipient_status'], 'sms_message_recipients_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_message_recipients');
        Schema::dropIfExists('sms_messages');
        Schema::dropIfExists('sms_subscribers');
    }
};
