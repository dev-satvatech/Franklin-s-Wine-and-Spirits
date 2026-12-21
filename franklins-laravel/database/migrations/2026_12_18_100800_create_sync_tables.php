<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Audit log of BottlePOS sync runs, and the review queue for records the sync could not link
 * safely. Nothing is merged automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_runs', function (Blueprint $table) {
            $table->id('sync_run_id');
            $table->string('sync_run_type', 20);
            $table->string('sync_run_status', 20)->default('running');
            $table->timestamp('sync_run_started_at')->index();
            $table->timestamp('sync_run_finished_at')->nullable();
            $table->unsignedInteger('sync_run_seen_count')->default(0);
            $table->unsignedInteger('sync_run_created_count')->default(0);
            $table->unsignedInteger('sync_run_updated_count')->default(0);
            $table->unsignedInteger('sync_run_deactivated_count')->default(0);
            $table->unsignedInteger('sync_run_issue_count')->default(0);
            $table->text('sync_run_error_message')->nullable();
            $table->timestamp('sync_run_created_at')->nullable();
            $table->timestamp('sync_run_updated_at')->nullable();
        });

        Schema::create('sync_issues', function (Blueprint $table) {
            $table->id('sync_issue_id');
            $table->foreignId('sync_run_id')->nullable()->constrained('sync_runs', 'sync_run_id')->nullOnDelete();
            $table->string('sync_issue_kind', 30);
            $table->string('sync_issue_bottlepos_id', 64)->nullable();
            $table->string('sync_issue_code_raw', 32)->nullable();
            $table->json('sync_issue_details')->nullable();
            $table->string('sync_issue_status', 20)->default('open');
            $table->foreignId('user_id')->nullable()->constrained('users', 'id')->nullOnDelete(); // staff member who resolved it
            $table->timestamp('sync_issue_resolved_at')->nullable();
            $table->timestamp('sync_issue_created_at')->nullable();
            $table->timestamp('sync_issue_updated_at')->nullable();

            $table->index(['sync_issue_status', 'sync_issue_kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_issues');
        Schema::dropIfExists('sync_runs');
    }
};
