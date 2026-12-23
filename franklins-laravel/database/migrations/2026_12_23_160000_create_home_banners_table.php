<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The slides of the home page's banner slider. Uploaded images are in the media table. The two slides that were fixed in
 * the page until now become the first rows, so the home page looks the same after migrating; their images stay in
 * public/assets/img/banners.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_banners', function (Blueprint $table) {
            $table->id('home_banner_id');
            $table->string('home_banner_alt', 255)->comment('what the image says, for screen readers and search engines');
            $table->string('home_banner_url', 500)->nullable()->comment('a full address, or a page of this site such as /deals');
            $table->unsignedSmallInteger('home_banner_sort_order')->default(0);
            $table->boolean('home_banner_is_active')->default(true);
            $table->boolean('home_banner_use_original')->default(false)->comment('0 = optimized WebP copy, 1 = the file as uploaded');
            $table->string('home_banner_default_image', 255)->nullable()->comment('a path under public/, until an image is uploaded');
            $table->string('home_banner_default_phone_image', 255)->nullable()->comment('the same for the phone image');
            $table->timestamp('home_banner_created_at')->nullable();
            $table->timestamp('home_banner_updated_at')->nullable();

            $table->index(['home_banner_is_active', 'home_banner_sort_order'], 'home_banners_active_order_index');
        });

        $slides = [
            ['Pickup or delivery, from your neighborhood bottle shop. Order online. Pay online, or pay our driver with cash or card. Shop now.', '/shop'],
            ['Local delivery: delivered to your door within the hour. Lebanon, Mount Juliet and Gallatin. $5 delivery, free over $100. Order for delivery.', '/shop?delivery=1'],
        ];
        foreach ($slides as $i => [$alt, $url]) {
            $number = $i + 1;
            DB::table('home_banners')->insert([
                'home_banner_alt' => $alt,
                'home_banner_url' => $url,
                'home_banner_sort_order' => $number,
                'home_banner_default_image' => "assets/img/banners/banner-{$number}-desktop.webp",
                'home_banner_default_phone_image' => "assets/img/banners/banner-{$number}-mobile.webp",
                'home_banner_created_at' => now(),
                'home_banner_updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('home_banners');
    }
};
