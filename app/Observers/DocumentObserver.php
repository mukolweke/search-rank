<?php

namespace App\Observers;

use App\Models\Document;
use App\Services\Search\MeilisearchSearch;

class DocumentObserver
{
    public function __construct(
        private readonly MeilisearchSearch $meilisearch
    ) {}

    /**
     * Handle the Document "created" event.
     */
    public function created(Document $document): void
    {
        if ($this->meilisearch->isAvailable()) {
            $this->meilisearch->indexDocument($document);
        }
    }

    /**
     * Handle the Document "deleted" event.
     */
    public function deleted(Document $document): void
    {
        if ($this->meilisearch->isAvailable()) {
            $this->meilisearch->deleteDocument($document->id);
        }
    }
}
