<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Fill the database with TripMate's real content.
     *   php artisan db:seed
     */
    public function run(): void
    {
        $this->call([
            PlaceSeeder::class,
            TransportSeeder::class, // needs the places
            PhraseSeeder::class,
            GuideSeeder::class,
        ]);
    }
}
