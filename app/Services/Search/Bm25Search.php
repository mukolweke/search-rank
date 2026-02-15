<?php

namespace App\Services\Search;

use App\Models\Document;
use App\Models\SearchLog;
use App\Models\Term;
use App\Models\TermFrequency;
use App\Services\DocumentProcessor;
use App\Services\Search\Concerns\ExtractsSnippets;
use Illuminate\Support\Facades\Cache;

class Bm25Search
{
    use ExtractsSnippets;

    private const K1 = 1.5;   // Term frequency saturation parameter
    private const B = 0.75;   // Length normalization parameter

    private const AVG_DOC_LENGTH_CACHE_KEY = 'search:bm25:avg_doc_length';
    private const AVG_DOC_LENGTH_TTL = 3600; // 1 hour

    public function __construct(
        private readonly DocumentProcessor $documentProcessor
    ) {}

    /**
     * Execute BM25 search.
     *
     * @return array<int, array{id: int, title: string, content: string, score: float, snippet: string}>
     */
    public function search(string $query, int $limit = 10): array
    {
        $startTime = microtime(true);

        $queryTerms = $this->documentProcessor->tokenize($query);

        if (empty($queryTerms)) {
            $this->logSearch($query, 'bm25', 0, $startTime);

            return [];
        }

        $totalDocuments = Document::count();

        if ($totalDocuments === 0) {
            $this->logSearch($query, 'bm25', 0, $startTime);

            return [];
        }

        $avgDocLength = $this->getAverageDocumentLength();

        if ($avgDocLength <= 0) {
            $this->logSearch($query, 'bm25', 0, $startTime);

            return [];
        }

        $documentScores = [];

        foreach ($queryTerms as $termString) {
            $term = Term::where('term', $termString)->first();

            if (! $term) {
                continue;
            }

            $idf = $this->calculateIdf($term->document_frequency, $totalDocuments);

            $termFrequencies = TermFrequency::where('term_id', $term->id)->get();

            foreach ($termFrequencies as $tf) {
                $document = Document::find($tf->document_id);
                if (! $document || $document->word_count === 0) {
                    continue;
                }

                $score = $this->calculateBm25(
                    $tf->frequency,
                    $document->word_count,
                    $avgDocLength,
                    $idf
                );

                $documentScores[$tf->document_id] = ($documentScores[$tf->document_id] ?? 0) + $score;
            }
        }

        arsort($documentScores);

        $documentIds = array_slice(array_keys($documentScores), 0, $limit);

        if (empty($documentIds)) {
            $this->logSearch($query, 'bm25', 0, $startTime);

            return [];
        }

        $documents = Document::whereIn('id', $documentIds)->get()->keyBy('id');

        $results = [];
        foreach ($documentIds as $docId) {
            $document = $documents->get($docId);
            if ($document) {
                $results[] = [
                    'id' => $document->id,
                    'title' => $document->title,
                    'content' => $document->content,
                    'word_count' => $document->word_count,
                    'score' => round($documentScores[$docId], 6),
                    'snippet' => $this->extractSnippet($document->content, $queryTerms, 150),
                ];
            }
        }

        $this->logSearch($query, 'bm25', count($results), $startTime);

        return $results;
    }

    /**
     * BM25 IDF component.
     * IDF = log((N - df + 0.5) / (df + 0.5) + 1)
     */
    private function calculateIdf(int $documentFrequency, int $totalDocuments): float
    {
        if ($documentFrequency <= 0) {
            return 0;
        }

        $numerator = $totalDocuments - $documentFrequency + 0.5;
        $denominator = $documentFrequency + 0.5;

        return log($numerator / $denominator + 1);
    }

    /**
     * BM25 score for a single term in a document.
     * BM25 = IDF * ((tf * (k1 + 1)) / (tf + k1 * (1 - b + b * (dl / avgdl))))
     */
    private function calculateBm25(
        int $tf,
        int $docLength,
        float $avgDocLength,
        float $idf
    ): float {
        if ($avgDocLength <= 0) {
            return 0;
        }

        $lengthNorm = 1 - self::B + self::B * ($docLength / $avgDocLength);
        $tfComponent = ($tf * (self::K1 + 1)) / ($tf + self::K1 * $lengthNorm);

        return $idf * $tfComponent;
    }

    private function getAverageDocumentLength(): float
    {
        return Cache::remember(
            self::AVG_DOC_LENGTH_CACHE_KEY,
            self::AVG_DOC_LENGTH_TTL,
            fn () => (float) (Document::avg('word_count') ?? 0)
        );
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
