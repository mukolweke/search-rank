<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\SearchLog;
use App\Models\Term;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    /**
     * Get index statistics and recent searches.
     */
    public function index(): JsonResponse
    {
        $totalDocuments = Document::count();
        $totalTerms = Term::count();
        $avgDocLength = Document::avg('word_count') ?? 0;
        $recentSearches = SearchLog::orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'total_documents' => $totalDocuments,
            'total_terms' => $totalTerms,
            'avg_doc_length' => round((float) $avgDocLength, 2),
            'recent_searches' => $recentSearches,
        ]);
    }
}
