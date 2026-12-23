<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The notifications on the website's /notifications page. The image is in the media table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_notifications', function (Blueprint $table) {
            $table->id('site_notification_id');
            $table->string('site_notification_title', 150);
            $table->string('site_notification_body', 600);
            $table->string('site_notification_url', 500)->nullable()->comment('a full address, or a page of this site such as /deals');
            $table->timestamp('site_notification_published_at')->nullable()->comment('null = hidden');
            $table->timestamp('site_notification_created_at')->nullable();
            $table->timestamp('site_notification_updated_at')->nullable();

            $table->index(['site_notification_published_at', 'site_notification_id'], 'site_notifications_published_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_notifications');
    }
};
