<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tastings & events the store holds, and who said they are coming. Not to be confused with event_enquiries, which are
 * customers asking the store to supply their own event. See docs/events.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_events', function (Blueprint $table) {
            $table->id('store_event_id');
            $table->string('store_event_title');
            $table->string('store_event_slug', 150)->unique();
            $table->string('store_event_type', 20)->index();
            $table->string('store_event_status', 20);
            $table->string('store_event_summary', 300)->nullable();
            $table->text('store_event_description')->nullable();
            // dateTime, not timestamp: MySQL must never change these by itself. UTC, like every time.
            $table->dateTime('store_event_starts_at');
            $table->dateTime('store_event_ends_at')->nullable();
            $table->string('store_event_location')->nullable();
            // Null: no price is shown. 0: free.
            $table->decimal('store_event_price', 8, 2)->nullable();
            $table->boolean('store_event_rsvp_enabled')->default(false);
            // Null: no limit.
            $table->unsignedSmallInteger('store_event_capacity')->nullable();
            $table->unsignedSmallInteger('store_event_rsvp_max_guests')->nullable();
            // The last change of time, place or status guests may need to hear about; null when there is none.
            $table->dateTime('store_event_changed_at')->nullable();
            $table->timestamp('store_event_created_at')->nullable();
            $table->timestamp('store_event_updated_at')->nullable();

            $table->index(['store_event_status', 'store_event_starts_at']);
            $table->index('store_event_starts_at');
        });

        Schema::create('store_event_rsvps', function (Blueprint $table) {
            $table->id('store_event_rsvp_id');
            $table->foreignId('store_event_id')->constrained('store_events', 'store_event_id')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('store_event_rsvp_name');
            // Null only for guests staff add who have no email address.
            $table->string('store_event_rsvp_email')->nullable();
            $table->string('store_event_rsvp_phone', 20);
            $table->unsignedSmallInteger('store_event_rsvp_guests');
            $table->string('store_event_rsvp_status', 20);
            $table->dateTime('store_event_rsvp_age_confirmed_at')->nullable();
            $table->dateTime('store_event_rsvp_cancelled_at')->nullable();
            // The last email with the event's details.
            $table->dateTime('store_event_rsvp_emailed_at')->nullable();
            $table->timestamp('store_event_rsvp_created_at')->nullable();
            $table->timestamp('store_event_rsvp_updated_at')->nullable();

            $table->unique(['store_event_id', 'store_event_rsvp_email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_event_rsvps');
        Schema::dropIfExists('store_events');
    }
};
