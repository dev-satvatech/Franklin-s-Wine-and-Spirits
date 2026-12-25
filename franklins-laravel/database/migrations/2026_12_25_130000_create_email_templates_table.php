<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * What admins changed about the emails. The emails themselves are in App\Enums\EmailTemplate and their default words in
 * App\Services\Emails\EmailDefaults; one without a row here has its default words and is on, so nothing has to be seeded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id('email_template_id');
            $table->string('email_template_key', 50)->unique()->comment('App\Enums\EmailTemplate');
            $table->string('email_template_subject', 200)->nullable()->comment('null: the default');
            $table->string('email_template_title', 200)->nullable()->comment('null: the default');
            $table->text('email_template_body')->nullable()->comment('simple HTML; null: the default');
            $table->boolean('email_template_enabled')->default(true);
            $table->foreignId('user_id')->nullable()->comment('who changed it last')->constrained('users', 'id')->nullOnDelete();
            $table->timestamp('email_template_created_at')->nullable();
            $table->timestamp('email_template_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
