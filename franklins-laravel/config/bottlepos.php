<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Department names of BottlePOS on the website
    |--------------------------------------------------------------------------
    |
    | "Category Name" in BottlePOS => [department key, category key or null] on the website (owner decision 2026-12-30).
    | A name that is not here is looked up by the department's name, and becomes a new, inactive department when there is none.
    |
    */

    'departments' => [
        'LIQUOR' => ['spirits', null],
        'LIQUEUR' => ['spirits', 'liqueur'],
        'CBD HEMP' => ['thc', null],
        'MIXERS' => ['extras', 'mixers'],
        'SODA' => ['extras', 'soda-and-water'],
    ],

    'import' => [
        // Largest CSV file, in kilobytes. PHP's own upload_max_filesize and post_max_size count too.
        'max_kilobytes' => 10240,

        // A batch saves at most this many rows and starts no new one after this many seconds. The progress on the page moves per batch.
        'rows_per_batch' => 100,
        'seconds_per_batch' => 8,

        // A background job goes back in the queue after this many seconds. Together with one batch it must stay below the 60 seconds
        // of queue:work --timeout and below "retry_after" in config/queue.php.
        'seconds_per_job' => 40,

        // An import without any progress for this many seconds gets a new job (its worker was stopped, or the queue was emptied).
        'stalled_after' => 180,

        // A full import stops before it saves anything when its file has less than this share of the rows of the last full import. Staff can confirm that the file is complete.
        'smallest_share' => 0.8,

        // An item becomes inactive when it is missing from this many full imports in a row.
        'missing_limit' => 2,
    ],

];
