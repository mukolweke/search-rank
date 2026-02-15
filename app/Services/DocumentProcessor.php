<?php

namespace App\Services;

use App\Exceptions\DuplicateDocumentException;
use App\Models\Document;
use App\Models\Term;
use App\Models\TermFrequency;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DocumentProcessor
{
    /**
     * Common English stop words to filter out during tokenization.
     */
    private const STOP_WORDS = [
        'the', 'is', 'at', 'which', 'on', 'a', 'an', 'and', 'are', 'as', 'be',
        'by', 'for', 'from', 'has', 'he', 'in', 'is', 'it', 'its', 'of', 'or',
        'that', 'the', 'to', 'was', 'were', 'will', 'with', 'this', 'but',
        'they', 'have', 'had', 'what', 'when', 'where', 'who', 'how', 'all',
        'each', 'every', 'both', 'few', 'more', 'most', 'other', 'some',
        'such', 'no', 'nor', 'not', 'only', 'own', 'same', 'so', 'than',
        'too', 'very', 'can', 'just', 'should', 'now', 'i', 'me', 'my',
        'myself', 'we', 'our', 'ours', 'you', 'your', 'yours', 'he', 'him',
        'his', 'she', 'her', 'hers', 'it', 'its', 'they', 'them', 'their',
    ];

    /**
     * Process a document: create record, tokenize, and update inverted index.
     *
     * @throws DuplicateDocumentException When a document with identical content already exists
     */
    public function processDocument(string $title, string $content): Document
    {
        if ($this->isDuplicate($content)) {
            throw new DuplicateDocumentException('A document with identical content already exists.');
        }

        $terms = $this->tokenize($content);
        $wordCount = count($terms);

        return DB::transaction(function () use ($title, $content, $terms, $wordCount) {
            $document = Document::create([
                'title' => $title,
                'content' => $content,
                'word_count' => $wordCount,
            ]);

            $this->updateInvertedIndex($document, $terms);

            $this->invalidateSearchCache();

            return $document;
        });
    }

    /**
     * Tokenize text: lowercase, remove punctuation, split on whitespace, remove stop words.
     *
     * @return array<string>
     */
    public function tokenize(string $text): array
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        $stopWordsMap = array_flip(self::STOP_WORDS);

        return array_values(array_filter($words, function (string $word) use ($stopWordsMap) {
            return strlen($word) > 1 && ! isset($stopWordsMap[$word]);
        }));
    }

    /**
     * Update the inverted index for a document with its terms.
     *
     * @param  array<string>  $terms
     */
    private function updateInvertedIndex(Document $document, array $terms): void
    {
        $termCounts = array_count_values($terms);
        $totalTerms = count($terms);

        foreach ($termCounts as $termString => $frequency) {
            $term = Term::firstOrCreate(
                ['term' => $termString],
                ['document_frequency' => 0]
            );

            $tfScore = $totalTerms > 0 ? $frequency / $totalTerms : 0;

            TermFrequency::create([
                'document_id' => $document->id,
                'term_id' => $term->id,
                'frequency' => $frequency,
                'tf_score' => round($tfScore, 6),
            ]);

            $term->increment('document_frequency');
        }
    }

    /**
     * Remove a document and update the inverted index (decrement document_frequency).
     */
    public function removeDocument(Document $document): void
    {
        DB::transaction(function () use ($document) {
            $termIds = $document->termFrequencies()->pluck('term_id')->unique();

            $document->termFrequencies()->delete();

            foreach ($termIds as $termId) {
                $term = Term::find($termId);
                if ($term && $term->document_frequency > 0) {
                    $term->decrement('document_frequency');
                }
            }

            $document->delete();

            $this->invalidateSearchCache();
        });
    }

    /**
     * Check if a document with identical content already exists.
     */
    public function isDuplicate(string $content): bool
    {
        return Document::where('content', $content)->exists();
    }

    /**
     * Invalidate search cache when documents change.
     */
    private function invalidateSearchCache(): void
    {
        Cache::increment('search_cache_version');
        Cache::forget('search:bm25:avg_doc_length');
    }
}
