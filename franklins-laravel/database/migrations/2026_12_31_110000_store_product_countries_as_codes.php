<?php

use App\Support\Countries;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The country of a product was a text field and is a list now, saved as a code. A name typed before ("France", "usa") becomes its code,
 * so the shop's country filter has each country once. A text that is no country in the list stays as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Unique in PHP: for MySQL "us" and "US" are the same.
        foreach (DB::table('product_families')->whereNotNull('product_family_country')->pluck('product_family_country')->unique() as $value) {
            $code = Countries::code($value);
            if ($code !== $value) {
                DB::table('product_families')->where('product_family_country', $value)->update(['product_family_country' => $code]);
            }
        }
    }

    /** Which products had a name is not known any more, and codes worked before too. */
    public function down(): void {}
};
