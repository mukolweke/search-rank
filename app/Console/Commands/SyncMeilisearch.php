<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Services\Search\MeilisearchSearch;
use Illuminate\Console\Command;

class SyncMeilisearch extends Command
{
    protected $signature = 'meilisearch:sync';

    protected $description = 'Sync all documents to Meilisearch index';

    public function handle(MeilisearchSearch $meilisearch): int
    {
        $this->info('Syncing documents to Meilisearch...');

        if (! $meilisearch->isAvailable()) {
            $this->error('Meilisearch is not available. Ensure it is running.');
            $this->line('Expected host: '.config('scout.meilisearch.host'));

            return Command::FAILURE;
        }

        $documents = Document::all();
        $this->info("Found {$documents->count()} documents to index");

        $success = $meilisearch->indexDocuments($documents);

        if ($success) {
            $this->info('✓ All documents synced successfully!');

            return Command::SUCCESS;
        }

        $this->error('✗ Sync failed');

        return Command::FAILURE;
    }
}
