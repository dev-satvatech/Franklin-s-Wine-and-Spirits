<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Ready-made texts for the Admin Panel's Send SMS card. Messages keep their own copy, so changing one never changes history. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id('sms_template_id');
            $table->string('sms_template_title', 100)->unique()->comment('for staff, not sent');
            $table->text('sms_template_body');
            $table->timestamp('sms_template_created_at')->nullable();
            $table->timestamp('sms_template_updated_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_templates');
    }
};
