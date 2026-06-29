<?php
declare(strict_types=1);

namespace OptimAI\SEO;

/**
 * LinkAnalyzer checks internal links count and structure.
 */
class LinkAnalyzer
{
    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    public function checkInternalLinks(array $parsed): array
    {
        $maxDed = 4;
        $count = count($parsed['internal_links']);

        if ($count >= 3) {
            return [
                'id' => 'internal_links',
                'name' => 'Internal Links',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "$count internal links found",
            ];
        }

        return [
            'id' => 'internal_links',
            'name' => 'Internal Links',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "Only $count internal link(s) found — aim for at least 3",
        ];
    }
}
