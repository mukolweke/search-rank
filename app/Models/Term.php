<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Term extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'term',
        'document_frequency',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_frequency' => 'integer',
        ];
    }

    /**
     * Get the term frequencies for the term.
     */
    public function termFrequencies(): HasMany
    {
        return $this->hasMany(TermFrequency::class);
    }

    /**
     * Get the documents that contain this term.
     */
    public function documents()
    {
        return $this->belongsToMany(Document::class, 'term_frequencies')
            ->withPivot(['frequency', 'tf_score'])
            ->withTimestamps();
    }
}
