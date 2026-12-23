<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Statuses, notes and history for event enquiries and delivery claims. A note or a line of history belongs to exactly
 * one of the two and is deleted with it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_enquiries', function (Blueprint $table) {
            $table->string('event_enquiry_status', 20)->default('pending')->after('event_enquiry_id')->index()->comment('App\Enums\InquiryStatus');
        });

        Schema::table('delivery_claims', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('delivery_claim_id')->comment('the customer who may see it in My Account')->constrained('users', 'id')->nullOnDelete();
            $table->string('delivery_claim_status', 20)->default('pending')->after('user_id')->index()->comment('App\Enums\InquiryStatus');
            $table->text('delivery_claim_outcome')->nullable()->after('delivery_claim_wants')->comment('why it was resolved or rejected; the customer sees it');
        });

        Schema::create('inquiry_notes', function (Blueprint $table) {
            $table->id('inquiry_note_id');
            $this->belongsToOneInquiry($table);
            $table->foreignId('user_id')->nullable()->comment('who wrote it')->constrained('users', 'id')->nullOnDelete();
            $table->string('inquiry_note_author', 20)->comment('App\Enums\InquiryNoteAuthor');
            $table->string('inquiry_note_author_name')->comment('as it was then, so it stays when the account goes');
            $table->string('inquiry_note_author_email');
            $table->text('inquiry_note_body');
            $table->timestamp('inquiry_note_created_at')->nullable();
            $table->timestamp('inquiry_note_updated_at')->nullable();
        });

        Schema::create('inquiry_activities', function (Blueprint $table) {
            $table->id('inquiry_activity_id');
            $this->belongsToOneInquiry($table);
            $table->foreignId('inquiry_note_id')->nullable()->comment('the note that was emailed')->constrained('inquiry_notes', 'inquiry_note_id')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->comment('who did it')->constrained('users', 'id')->nullOnDelete();
            $table->string('inquiry_activity_type', 20)->comment('App\Enums\InquiryActivityType');
            $table->string('inquiry_activity_actor_name');
            $table->string('inquiry_activity_from', 20)->nullable()->comment('status before');
            $table->string('inquiry_activity_to', 20)->nullable()->comment('status after');
            $table->string('inquiry_activity_recipient')->nullable()->comment('email address, or the admin who was notified');
            $table->text('inquiry_activity_text')->nullable()->comment('reason of the status, or message to the admin');
            $table->timestamp('inquiry_activity_created_at')->nullable();
        });

        // Claims sent before this: they join the account with the same confirmed email, as guest orders do.
        DB::table('delivery_claims')->orderBy('delivery_claim_id')->each(function (object $claim) {
            $user = DB::table('users')->whereRaw('LOWER(email) = ?', [mb_strtolower($claim->delivery_claim_email)])->whereNotNull('email_verified_at')->value('id');
            if ($user !== null) {
                DB::table('delivery_claims')->where('delivery_claim_id', $claim->delivery_claim_id)->update(['user_id' => $user]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_activities');
        Schema::dropIfExists('inquiry_notes');

        Schema::table('delivery_claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropIndex(['delivery_claim_status']);
            $table->dropColumn(['delivery_claim_status', 'delivery_claim_outcome']);
        });
        Schema::table('event_enquiries', function (Blueprint $table) {
            $table->dropIndex(['event_enquiry_status']);
            $table->dropColumn('event_enquiry_status');
        });
    }

    private function belongsToOneInquiry(Blueprint $table): void
    {
        $table->foreignId('event_enquiry_id')->nullable()->constrained('event_enquiries', 'event_enquiry_id')->cascadeOnDelete();
        $table->foreignId('delivery_claim_id')->nullable()->constrained('delivery_claims', 'delivery_claim_id')->cascadeOnDelete();
    }
};
