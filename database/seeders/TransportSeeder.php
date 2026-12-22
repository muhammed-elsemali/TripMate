<?php

namespace Database\Seeders;

use App\Services\TransportGraphBuilder;
use Illuminate\Database\Seeder;

/**
 * Builds the whole transport graph from database/seeders/data/transport.php.
 * The rules live in App\Services\TransportGraphBuilder (also used by the admin when a place moves).
 * Safe to run again: the graph is rebuilt from scratch every time, from the CURRENT places
 * (so coordinates edited in the admin are respected).
 *   php artisan db:seed --class=TransportSeeder
 */
class TransportSeeder extends Seeder
{
    public function run(TransportGraphBuilder $builder): void
    {
        $builder->rebuildAll();
    }
}
