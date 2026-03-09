<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\SearchLog;
use App\Models\Term;
use App\Services\Search\MeilisearchSearch;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    /**
     * Get index statistics, performance by algorithm, and recent searches.
     */
    public function index(MeilisearchSearch $meilisearch): JsonResponse
    {
        $totalDocuments = Document::count();
        $totalTerms = Term::count();
        $avgDocLength = Document::avg('word_count') ?? 0;
        $recentSearches = SearchLog::orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $performanceByAlgorithm = SearchLog::query()
            ->selectRaw('algorithm, AVG(execution_time_ms) as avg_time_ms, COUNT(*) as search_count')
            ->groupBy('algorithm')
            ->get()
            ->keyBy('algorithm');

        $meilisearchStats = $meilisearch->isAvailable() ? $meilisearch->getStats() : null;

        return response()->json([
            'total_documents' => $totalDocuments,
            'total_terms' => $totalTerms,
            'avg_doc_length' => round((float) $avgDocLength, 2),
            'recent_searches' => $recentSearches,
            'performance_by_algorithm' => $performanceByAlgorithm->toArray(),
            'meilisearch_stats' => $meilisearchStats,
        ]);
    }
}
