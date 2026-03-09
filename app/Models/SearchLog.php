<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchLog extends Model
{

    /**
     * The algorithms that can be used for searching.
     *
     * @var string
     */
    const BM25_ALGO = 'bm25';

    const TFIDF_ALGO = 'tfidf';

    const MEILISEARCH_ALGO = 'meilisearch';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'query',
        'algorithm',
        'results_count',
        'execution_time_ms',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'results_count' => 'integer',
            'execution_time_ms' => 'float',
        ];
    }
}
