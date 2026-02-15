<?php

namespace App\Services\Search\Concerns;

trait ExtractsSnippets
{
    /**
     * Extract a snippet from content with query terms highlighted.
     *
     * @param  array<string>  $queryTerms
     */
    protected function extractSnippet(string $content, array $queryTerms, int $length = 150): string
    {
        $content = strip_tags($content);
        $content = preg_replace('/\s+/', ' ', $content);
        $content = trim($content);

        if (strlen($content) <= $length) {
            return $this->highlightTerms($content, $queryTerms);
        }

        $lowerContent = mb_strtolower($content);
        $bestPos = 0;
        $bestScore = -1;

        foreach ($queryTerms as $term) {
            $pos = mb_strpos($lowerContent, $term);
            if ($pos !== false) {
                $start = max(0, $pos - (int) ($length / 2));
                $substring = mb_substr($content, $start, $length);
                $termCount = substr_count(mb_strtolower($substring), $term);
                if ($termCount > $bestScore) {
                    $bestScore = $termCount;
                    $bestPos = $start;
                }
            }
        }

        $snippet = mb_substr($content, $bestPos, $length);
        if ($bestPos > 0) {
            $snippet = '...'.$snippet;
        }
        if ($bestPos + $length < strlen($content)) {
            $snippet .= '...';
        }

        return $this->highlightTerms($snippet, $queryTerms);
    }

    /**
     * @param  array<string>  $terms
     */
    protected function highlightTerms(string $text, array $terms): string
    {
        foreach ($terms as $term) {
            $text = preg_replace(
                '/('.preg_quote($term, '/').')/iu',
                '<mark>$1</mark>',
                $text
            );
        }

        return $text;
    }
}
