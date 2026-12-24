<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Admin notes and customer notes. The default is the private kind, so a note never reaches a customer by accident. Notes on
 * claims from before this were shown to the customer, so they are customer notes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiry_notes', function (Blueprint $table) {
            $table->string('inquiry_note_type', 20)->default('admin')->after('user_id')->comment('App\Enums\InquiryNoteType');
        });

        DB::table('inquiry_notes')->whereNotNull('delivery_claim_id')->update(['inquiry_note_type' => 'customer']);
    }

    /** The version before this shows customers every note on their claim, so admin notes on claims can't stay. */
    public function down(): void
    {
        DB::table('inquiry_notes')->whereNotNull('delivery_claim_id')->where('inquiry_note_type', 'admin')->delete();

        Schema::table('inquiry_notes', function (Blueprint $table) {
            $table->dropColumn('inquiry_note_type');
        });
    }
};
