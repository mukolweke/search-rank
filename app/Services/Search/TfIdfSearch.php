<?php

namespace App\Services\Search;

use App\Models\Document;
use App\Models\SearchLog;
use App\Models\Term;
use App\Models\TermFrequency;
use App\Services\DocumentProcessor;
use App\Services\Search\Concerns\ExtractsSnippets;

class TfIdfSearch
{
    use ExtractsSnippets;

    public function __construct(
        private readonly DocumentProcessor $documentProcessor
    ) {}

    /**
     * Execute TF-IDF search.
     *
     * @return array<int, array{id: int, title: string, content: string, score: float, snippet: string}>
     */
    public function search(string $query, int $limit = 10): array
    {
        $startTime = microtime(true);

        $queryTerms = $this->documentProcessor->tokenize($query);

        if (empty($queryTerms)) {
            $this->logSearch($query, 'tfidf', 0, $startTime);

            return [];
        }

        $totalDocuments = $this->getTotalDocuments();

        if ($totalDocuments === 0) {
            $this->logSearch($query, 'tfidf', 0, $startTime);

            return [];
        }

        $documentScores = [];

        foreach ($queryTerms as $termString) {
            $term = Term::where('term', $termString)->first();

            if (! $term) {
                continue;
            }

            $termFrequencies = TermFrequency::where('term_id', $term->id)
                ->with('document')
                ->get();

            foreach ($termFrequencies as $tf) {
                $score = $this->calculateTfIdf($tf->term_id, $tf->document_id, $totalDocuments);

                $documentScores[$tf->document_id] = ($documentScores[$tf->document_id] ?? 0) + $score;
            }
        }

        arsort($documentScores);

        $documentIds = array_slice(array_keys($documentScores), 0, $limit);

        if (empty($documentIds)) {
            $this->logSearch($query, 'tfidf', 0, $startTime);

            return [];
        }

        $documents = Document::whereIn('id', $documentIds)
            ->get()
            ->keyBy('id');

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

        $this->logSearch($query, 'tfidf', count($results), $startTime);

        return $results;
    }

    /**
     * Calculate TF-IDF score for a term in a document.
     *
     * TF = (term frequency in doc) / (total terms in doc)
     * IDF = log(total documents / documents containing term)
     * TF-IDF = TF * IDF
     */
    private function calculateTfIdf(int $termId, int $documentId, int $totalDocuments): float
    {
        $tfRecord = TermFrequency::where('term_id', $termId)
            ->where('document_id', $documentId)
            ->first();

        if (! $tfRecord) {
            return 0;
        }

        $document = Document::find($documentId);
        if (! $document || $document->word_count === 0) {
            return 0;
        }

        $term = Term::find($termId);
        if (! $term || $term->document_frequency === 0) {
            return 0;
        }

        $tf = $tfRecord->frequency / $document->word_count;
        $idf = log($totalDocuments / $term->document_frequency + 1);

        return $tf * $idf;
    }

    private function getTotalDocuments(): int
    {
        return Document::count();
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
