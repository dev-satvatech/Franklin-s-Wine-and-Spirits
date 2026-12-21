<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Product tags such as "New", "Staff pick" or "Local" (owner request 2026-12-21), and the map that
 * links tags to product items (many-to-many). Columns follow the prefix convention: the requested
 * tag_id is product_tag_id, name is product_tag_name, active is product_tag_is_active, and so on.
 * Deactivating a tag hides it on the site but keeps its mappings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_tags', function (Blueprint $table) {
            $table->id('product_tag_id');
            $table->string('product_tag_name', 191);
            $table->string('product_tag_slug', 191)->unique();
            $table->string('product_tag_icon')->nullable()->comment('Icon name or icon path');
            $table->string('product_tag_bg_color', 50)->nullable()->comment('HEX or CSS colour');
            $table->string('product_tag_text_color', 50)->nullable()->comment('HEX or CSS colour');
            $table->boolean('product_tag_is_active')->default(true)->index()->comment('1 = Active, 0 = Inactive');
            $table->timestamp('product_tag_created_at')->nullable();
            $table->timestamp('product_tag_updated_at')->nullable();
        });

        Schema::create('product_tag_map', function (Blueprint $table) {
            $table->id('product_tag_map_id');
            $table->foreignId('product_item_id')->constrained('product_items', 'product_item_id')->cascadeOnDelete();
            $table->foreignId('product_tag_id')->constrained('product_tags', 'product_tag_id')->cascadeOnDelete();
            $table->timestamp('product_tag_map_created_at')->nullable();
            $table->timestamp('product_tag_map_updated_at')->nullable();

            // The unique key starts with product_item_id, so it also serves lookups by product;
            // the foreign key adds a separate index on product_tag_id for lookups by tag.
            $table->unique(['product_item_id', 'product_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_tag_map');
        Schema::dropIfExists('product_tags');
    }
};
