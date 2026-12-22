<?php

namespace Database\Seeders;

use App\Services\ContentImporter;
use Illuminate\Database\Seeder;

/**
 * Adds the places from database/seeders/data/places.php that are MISSING (by slug).
 * Existing places are never overwritten, so edits made in the admin stay.
 * To restore the data file on purpose: php artisan content:reset
 *
 * NOTE: coordinates in the data file are APPROXIMATE and must be checked by a human.
 */
class PlaceSeeder extends Seeder
{
    public function run(ContentImporter $importer): void
    {
        $importer->places(overwrite: false);
    }
}
