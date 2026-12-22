<?php

namespace App\Console\Commands;

use App\Services\ContentImporter;
use App\Services\TransportGraphBuilder;
use Illuminate\Console\Command;

/**
 * php artisan content:reset
 * Writes the places and phrases from the data files AGAIN, over any admin edits,
 * then rebuilds the transport graph. Asks for confirmation first.
 *   --prune   also delete places/phrases that are NOT in the data files (created in the admin)
 *   --force   do not ask (for scripts and tests)
 */
class ContentReset extends Command
{
    protected $signature = 'content:reset {--prune : also delete rows that are not in the data files} {--force : do not ask for confirmation}';

    protected $description = 'Restore places, phrases and guides from database/seeders/data (overwrites admin edits)';

    public function handle(ContentImporter $importer, TransportGraphBuilder $graph): int
    {
        $this->warn('This overwrites places, phrases and guides with the data files. Edits made in the admin to these rows will be LOST.');
        if ($this->option('prune')) {
            $this->warn('--prune: places and phrases created in the admin (not in the data files) will be DELETED.');
        }

        if (! $this->option('force') && ! $this->confirm('Do you really want to continue?', false)) {
            $this->info('Nothing changed.');

            return self::SUCCESS;
        }

        $places = $importer->places(overwrite: true, prune: (bool) $this->option('prune'));
        $phrases = $importer->phrases(overwrite: true, prune: (bool) $this->option('prune'));
        $guides = $importer->guides(overwrite: true, prune: (bool) $this->option('prune'));
        $graph->rebuildAll();

        $this->table(['', 'created', 'updated', 'deleted'], [
            ['places', $places['created'], $places['updated'], $places['deleted']],
            ['phrases', $phrases['created'], $phrases['updated'], $phrases['deleted']],
            ['guides', $guides['created'], $guides['updated'], $guides['deleted']],
        ]);
        $this->info('Done. The transport graph was rebuilt.');

        return self::SUCCESS;
    }
}
