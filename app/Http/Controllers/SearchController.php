<?php

namespace App\Http\Controllers;

use App\Services\Search\TfIdfSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SearchController extends Controller
{
    private const CACHE_TTL_MINUTES = 60;

    public function __construct(
        private readonly TfIdfSearch $tfIdfSearch
    ) {}

    /**
     * Execute search with specified algorithm.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => 'required|string|max:255',
            'algorithm' => 'in:tfidf,bm25',
            'limit' => 'integer|min:1|max:100',
        ]);

        $algorithm = $validated['algorithm'] ?? 'tfidf';
        $limit = $validated['limit'] ?? 10;
        $query = trim($validated['query']);

        if ($algorithm === 'bm25') {
            return response()->json([
                'message' => 'BM25 algorithm will be implemented in Phase 2',
                'data' => [],
                'execution_time_ms' => 0,
            ]);
        }

        $cacheKey = $this->buildCacheKey($algorithm, $query, $limit);

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return response()->json(array_merge($cached, ['cached' => true]));
        }

        $results = $this->tfIdfSearch->search($query, $limit);

        $lastLog = \App\Models\SearchLog::latest()->first();

        $response = [
            'data' => $results,
            'algorithm' => 'tfidf',
            'execution_time_ms' => $lastLog?->execution_time_ms ?? 0,
            'cached' => false,
        ];

        Cache::put($cacheKey, $response, now()->addMinutes(self::CACHE_TTL_MINUTES));

        return response()->json($response);
    }

    private function buildCacheKey(string $algorithm, string $query, int $limit): string
    {
        $normalized = strtolower(trim($query));
        $hash = md5($normalized);
        $version = Cache::get('search_cache_version', 0);

        return "search:{$algorithm}:{$hash}:{$limit}:v{$version}";
    }
}
