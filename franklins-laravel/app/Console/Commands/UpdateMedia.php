<?php

namespace App\Console\Commands;

use App\Services\Media\MediaLibrary;
use Illuminate\Console\Command;

/** The same as "Update existing images" on the Storeback Setting page, for a server with many images. */
class UpdateMedia extends Command
{
    protected $signature = 'media:update {--force : Also make the copies again of images that are up to date}';

    protected $description = 'Make the smaller copies of uploaded images again with today\'s settings, and move older images to their folder';

    public function handle(MediaLibrary $library): int
    {
        $result = $library->update(seconds: null, force: (bool) $this->option('force'));
        $this->info("{$result['updated']} images updated.");
        if ($result['missing'] > 0) {
            $this->warn("{$result['missing']} images have no file any more. The Laravel log has their ids.");
        }

        return self::SUCCESS;
    }
}
