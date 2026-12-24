<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central media (owner request 2026-12-24): uploads are kept in a folder per use (media/product_family/, media/slider/, ...),
 * and the same image uploaded twice shares its files. Two columns for that; the rest of the table stays the package's.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->string('directory', 120)->nullable()->index()->comment('Folder on the disk; null: a folder named after the id');
            $table->char('content_hash', 64)->nullable()->index()->comment('sha256 of the uploaded file');
        });
    }

    /** Only before images are uploaded: the files of later uploads can't be found without these columns. */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropIndex(['directory']);
            $table->dropIndex(['content_hash']);
            $table->dropColumn(['directory', 'content_hash']);
        });
    }
};
