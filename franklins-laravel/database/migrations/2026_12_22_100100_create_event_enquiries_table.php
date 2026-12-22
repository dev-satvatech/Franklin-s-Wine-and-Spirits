<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Enquiries sent from the Weddings, Parties & Events page (D033). event_enquiry_notified_at is when the
 * store's email was handed to the mailer; empty means the email failed and the row needs a look.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_enquiries', function (Blueprint $table) {
            $table->id('event_enquiry_id');
            $table->string('event_enquiry_first_name', 100);
            $table->string('event_enquiry_last_name', 100);
            $table->string('event_enquiry_email');
            $table->string('event_enquiry_phone', 20);
            $table->string('event_enquiry_contact_by', 20);
            $table->string('event_enquiry_type', 50);
            $table->date('event_enquiry_date');
            $table->unsignedSmallInteger('event_enquiry_guests');
            $table->string('event_enquiry_hours', 30)->nullable();
            $table->string('event_enquiry_venue')->nullable();
            $table->json('event_enquiry_drinks')->nullable();
            $table->string('event_enquiry_budget', 30)->nullable();
            $table->string('event_enquiry_fulfilment', 20);
            $table->text('event_enquiry_details')->nullable();
            $table->timestamp('event_enquiry_age_confirmed_at');
            $table->timestamp('event_enquiry_notified_at')->nullable();
            $table->timestamp('event_enquiry_created_at')->nullable();
            $table->timestamp('event_enquiry_updated_at')->nullable();

            $table->index('event_enquiry_date');
            $table->index('event_enquiry_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_enquiries');
    }
};
