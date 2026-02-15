<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TermFrequency extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'document_id',
        'term_id',
        'frequency',
        'tf_score',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_id' => 'integer',
            'term_id' => 'integer',
            'frequency' => 'integer',
            'tf_score' => 'float',
        ];
    }

    /**
     * Get the document that owns the term frequency.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the term that owns the term frequency.
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }
}
