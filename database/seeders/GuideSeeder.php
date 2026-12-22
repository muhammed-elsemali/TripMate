<?php

namespace Database\Seeders;

use App\Services\ContentImporter;
use Illuminate\Database\Seeder;

/**
 * Adds the guides from database/seeders/data/guides.php that are MISSING (by slug), with their items.
 * Existing guides (maybe edited in the admin) are never overwritten or deleted.
 * To restore the data file on purpose: php artisan content:reset
 */
class GuideSeeder extends Seeder
{
    public function run(ContentImporter $importer): void
    {
        $importer->guides(overwrite: false);
    }
}
