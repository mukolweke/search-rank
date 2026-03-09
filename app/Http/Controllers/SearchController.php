<?php

namespace App\Http\Controllers;

use App\Models\SearchLog;
use App\Services\Search\Bm25Search;
use App\Services\Search\MeilisearchSearch;
use App\Services\Search\TfIdfSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SearchController extends Controller
{
    private const CACHE_TTL_MINUTES = 60;

    public function __construct(
        private readonly TfIdfSearch $tfIdfSearch,
        private readonly Bm25Search $bm25Search,
        private readonly MeilisearchSearch $meilisearchSearch
    ) {}

    /**
     * Execute search with specified algorithm.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => 'required|string|max:255',
            'algorithm' => 'in:' . implode(',', [SearchLog::TFIDF_ALGO, SearchLog::BM25_ALGO, SearchLog::MEILISEARCH_ALGO]),
            'limit' => 'integer|min:1|max:100',
        ]);

        $algorithm = $validated['algorithm'] ?? SearchLog::TFIDF_ALGO;
        $limit = $validated['limit'] ?? 10;
        $query = trim($validated['query']);

        $cacheKey = $this->buildCacheKey($algorithm, $query, $limit);

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return response()->json(array_merge($cached, ['cached' => true]));
        }

        $results = match ($algorithm) {
            SearchLog::BM25_ALGO => $this->bm25Search->search($query, $limit),
            SearchLog::MEILISEARCH_ALGO => $this->meilisearchSearch->search($query, $limit),
            default => $this->tfIdfSearch->search($query, $limit),
        };

        $lastLog = \App\Models\SearchLog::latest()->first();

        $response = [
            'data' => $results,
            'algorithm' => $algorithm,
            'execution_time_ms' => $lastLog?->execution_time_ms ?? 0,
            'cached' => false,
        ];

        Cache::put($cacheKey, $response, now()->addMinutes(self::CACHE_TTL_MINUTES));

        return response()->json($response);
    }

    /**
     * Compare all three algorithms side-by-side.
     */
    public function compare(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => 'required|string|max:255',
            'limit' => 'integer|min:1|max:50',
        ]);

        $query = trim($validated['query']);
        $limit = $validated['limit'] ?? 10;

        $tfidfResults = $this->tfIdfSearch->search($query, $limit);
        $bm25Results = $this->bm25Search->search($query, $limit);
        $meilisearchResults = $this->meilisearchSearch->search($query, $limit);

        $tfidfLog = SearchLog::where('algorithm', SearchLog::TFIDF_ALGO)->latest()->first();
        $bm25Log = SearchLog::where('algorithm', SearchLog::BM25_ALGO)->latest()->first();
        $meilisearchLog = SearchLog::where('algorithm', SearchLog::MEILISEARCH_ALGO)->latest()->first();

        return response()->json([
            'query' => $query,
            'tfidf' => [
                'data' => $tfidfResults,
                'total' => count($tfidfResults),
                'execution_time_ms' => round($tfidfLog?->execution_time_ms ?? 0, 2),
            ],
            'bm25' => [
                'data' => $bm25Results,
                'total' => count($bm25Results),
                'execution_time_ms' => round($bm25Log?->execution_time_ms ?? 0, 2),
            ],
            'meilisearch' => [
                'data' => $meilisearchResults,
                'total' => count($meilisearchResults),
                'execution_time_ms' => round($meilisearchLog?->execution_time_ms ?? 0, 2),
            ],
        ]);
    }

    /**
     * Clear all cached search results.
     */
    public function clearCache(): JsonResponse
    {
        $version = Cache::get('search_cache_version', 0);
        Cache::put('search_cache_version', $version + 1);

        return response()->json([
            'message' => 'Search cache cleared successfully',
        ]);
    }

    private function buildCacheKey(string $algorithm, string $query, int $limit): string
    {
        $normalized = strtolower(trim($query));
        $hash = md5($normalized);
        $version = Cache::get('search_cache_version', 0);

        return "search:{$algorithm}:{$hash}:{$limit}:v{$version}";
    }
}
