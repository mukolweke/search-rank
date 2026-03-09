<?php

namespace App\Services\Search;

use App\Models\Document;
use App\Models\SearchLog;
use App\Services\DocumentProcessor;
use App\Services\Search\Concerns\ExtractsSnippets;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MeilisearchSearch
{
    use ExtractsSnippets;

    private string $host;

    private ?string $apiKey;

    private string $index = 'documents';

    public function __construct()
    {
        $this->host = rtrim(config('scout.meilisearch.host', 'http://localhost:7700'), '/');
        $this->apiKey = config('scout.meilisearch.key');
    }

    /**
     * Execute Meilisearch search.
     *
     * @return array<int, array{id: int, title: string, content: string, word_count: int, score: float, snippet: string}>
     */
    public function search(string $query, int $limit = 10): array
    {
        $startTime = microtime(true);

        $queryTerms = app(DocumentProcessor::class)->tokenize($query);

        if (empty(trim($query))) {
            $this->logSearch($query, 'meilisearch', 0, $startTime);

            return [];
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders($this->getHeaders())
                ->post("{$this->host}/indexes/{$this->index}/search", [
                    'q' => $query,
                    'limit' => $limit,
                    'attributesToRetrieve' => ['id', 'title', 'content', 'word_count'],
                    'showRankingScore' => true,
                ]);

            $executionTime = (microtime(true) - $startTime) * 1000;

            if (! $response->successful()) {
                Log::warning('Meilisearch search failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                $this->logSearch($query, 'meilisearch', 0, $startTime);

                return [];
            }

            $data = $response->json();
            $hits = $data['hits'] ?? [];

            $results = [];
            foreach ($hits as $hit) {
                $content = $hit['content'] ?? '';
                $queryTermsForSnippet = ! empty($queryTerms) ? $queryTerms : array_filter(explode(' ', $query));

                $results[] = [
                    'id' => (int) $hit['id'],
                    'title' => $hit['title'] ?? '',
                    'content' => $content,
                    'word_count' => $hit['word_count'] ?? 0,
                    'score' => round((float) ($hit['_rankingScore'] ?? 0), 6),
                    'snippet' => $this->extractSnippet($content, $queryTermsForSnippet, 150),
                ];
            }

            $this->logSearch($query, 'meilisearch', count($results), $startTime);

            return $results;
        } catch (\Exception $e) {
            Log::error('Meilisearch search exception', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);
            $this->logSearch($query, 'meilisearch', 0, $startTime);

            return [];
        }
    }

    /**
     * Index a single document to Meilisearch.
     */
    public function indexDocument(Document $document): bool
    {
        try {
            $response = Http::timeout(5)
                ->withHeaders($this->getHeaders())
                ->post("{$this->host}/indexes/{$this->index}/documents", [
                    [
                        'id' => $document->id,
                        'title' => $document->title,
                        'content' => $document->content,
                        'word_count' => $document->word_count ?? 0,
                        'created_at' => $document->created_at?->timestamp ?? time(),
                    ],
                ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Meilisearch index failed', ['document_id' => $document->id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Index multiple documents in bulk.
     *
     * @param  iterable<Document>  $documents
     */
    public function indexDocuments(iterable $documents): bool
    {
        $payload = [];
        foreach ($documents as $doc) {
            $payload[] = [
                'id' => $doc->id,
                'title' => $doc->title,
                'content' => $doc->content,
                'word_count' => $doc->word_count ?? 0,
                'created_at' => $doc->created_at?->timestamp ?? time(),
            ];
        }

        if (empty($payload)) {
            return true;
        }

        try {
            $response = Http::timeout(30)
                ->withHeaders($this->getHeaders())
                ->post("{$this->host}/indexes/{$this->index}/documents", $payload);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Meilisearch bulk index failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Remove document from Meilisearch index.
     */
    public function deleteDocument(int $documentId): bool
    {
        try {
            $response = Http::timeout(5)
                ->withHeaders($this->getHeaders())
                ->delete("{$this->host}/indexes/{$this->index}/documents/{$documentId}");

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Meilisearch delete failed', ['document_id' => $documentId, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Get Meilisearch index statistics.
     */
    public function getStats(): ?array
    {
        try {
            $response = Http::timeout(3)
                ->withHeaders($this->getHeaders())
                ->get("{$this->host}/indexes/{$this->index}/stats");

            return $response->successful() ? $response->json() : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Check if Meilisearch is available.
     */
    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(2)->get("{$this->host}/health");

            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    private function getHeaders(): array
    {
        $headers = ['Content-Type' => 'application/json'];
        if ($this->apiKey) {
            $headers['Authorization'] = 'Bearer '.$this->apiKey;
        }

        return $headers;
    }

    private function logSearch(string $query, string $algorithm, int $resultsCount, float $startTime): void
    {
        $executionTime = (microtime(true) - $startTime) * 1000;

        SearchLog::create([
            'query' => $query,
            'algorithm' => $algorithm,
            'results_count' => $resultsCount,
            'execution_time_ms' => round($executionTime, 2),
        ]);
    }
}
