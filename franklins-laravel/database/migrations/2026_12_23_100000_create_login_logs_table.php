<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Sign-ins and failed sign-ins on the website and the staff portal. Rows are deleted after a year (App\Models\LoginLog). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_logs', function (Blueprint $table) {
            $table->id('login_log_id');
            $table->foreignId('user_id')->nullable()->comment('the account with this email, if there is one')->constrained('users', 'id')->nullOnDelete();
            $table->string('login_log_email')->comment('as typed, or the account\'s own');
            $table->string('login_log_portal', 20)->comment('App\Enums\LoginPortal');
            $table->string('login_log_method', 20)->comment('App\Enums\LoginMethod');
            $table->boolean('login_log_successful');
            $table->string('login_log_failure', 20)->nullable()->comment('App\Enums\LoginFailure, empty when successful');
            $table->string('login_log_ip', 45)->nullable()->comment('IPv4 or IPv6');
            $table->string('login_log_user_agent', 500)->nullable()->comment('what the browser says it is');
            $table->timestamp('login_log_created_at')->nullable()->index();

            $table->index('login_log_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_logs');
    }
};
