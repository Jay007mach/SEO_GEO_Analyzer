<?php
declare(strict_types=1);

namespace OptimAI\GEO;

/**
 * OpenGraphAnalyzer checks presence of OpenGraph tags for rich AI previews.
 */
class OpenGraphAnalyzer
{
    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    public function checkOpenGraph(array $parsed): array
    {
        $maxDed = 3;
        $hasOg = !empty($parsed['og_title']) || !empty($parsed['og_description']) || !empty($parsed['og_image']);

        if ($hasOg) {
            return [
                'id'        => 'opengraph_tags',
                'name'      => 'OpenGraph Metadata',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'OpenGraph tags detected (og:title, og:description, or og:image)',
            ];
        }

        return [
            'id'        => 'opengraph_tags',
            'name'      => 'OpenGraph Metadata',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No OpenGraph metadata found — add og:title and og:description',
        ];
    }
}
