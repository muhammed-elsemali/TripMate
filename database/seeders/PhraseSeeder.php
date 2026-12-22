<?php

namespace Database\Seeders;

use App\Services\ContentImporter;
use Illuminate\Database\Seeder;

/**
 * Adds the phrases from database/seeders/data/phrases.php that are MISSING (by slug).
 * Existing phrases (maybe edited in the admin) are never overwritten or deleted.
 * To restore the data file on purpose: php artisan content:reset
 */
class PhraseSeeder extends Seeder
{
    public function run(ContentImporter $importer): void
    {
        $importer->phrases(overwrite: false);
    }
}
