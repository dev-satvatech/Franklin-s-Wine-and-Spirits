<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Announcements from admins to everyone who uses the Admin Panel, and who has seen or dismissed each one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_announcements', function (Blueprint $table) {
            $table->id('staff_announcement_id');
            $table->foreignId('user_id')->nullable()->comment('the admin who wrote it')->constrained('users', 'id')->nullOnDelete();
            $table->string('staff_announcement_type', 20)->comment('info, update, reminder, warning or alert');
            $table->string('staff_announcement_display', 20)->comment('once = shown one time, sticky = until dismissed or resolved');
            $table->string('staff_announcement_title', 150);
            $table->text('staff_announcement_body');
            $table->timestamp('staff_announcement_resolved_at')->nullable()->comment('no longer shown to anyone; stays in the history');
            $table->foreignId('staff_announcement_resolved_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->timestamp('staff_announcement_created_at')->nullable();
            $table->timestamp('staff_announcement_updated_at')->nullable();
        });

        Schema::create('staff_announcement_reads', function (Blueprint $table) {
            $table->id('staff_announcement_read_id');
            $table->foreignId('staff_announcement_id')->constrained('staff_announcements', 'staff_announcement_id')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->timestamp('staff_announcement_read_seen_at')->nullable();
            $table->timestamp('staff_announcement_read_dismissed_at')->nullable();
            $table->timestamp('staff_announcement_read_created_at')->nullable();
            $table->timestamp('staff_announcement_read_updated_at')->nullable();

            $table->unique(['staff_announcement_id', 'user_id'], 'staff_announcement_reads_announcement_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_announcement_reads');
        Schema::dropIfExists('staff_announcements');
    }
};
