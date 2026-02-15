<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'content',
        'word_count',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'word_count' => 'integer',
        ];
    }

    /**
     * Get the term frequencies for the document.
     */
    public function termFrequencies(): HasMany
    {
        return $this->hasMany(TermFrequency::class);
    }

    /**
     * Get the terms for the document through term frequencies.
     */
    public function terms()
    {
        return $this->belongsToMany(Term::class, 'term_frequencies')
            ->withPivot(['frequency', 'tf_score'])
            ->withTimestamps();
    }
}
