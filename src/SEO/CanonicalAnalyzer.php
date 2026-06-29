<?php
declare(strict_types=1);

namespace OptimAI\SEO;

/**
 * CanonicalAnalyzer checks the presence and value of the canonical tag.
 */
class CanonicalAnalyzer
{
    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    public function checkCanonicalTag(array $parsed): array
    {
        $maxDed = 5;

        if ($parsed['canonical'] !== null && !empty($parsed['canonical'])) {
            return [
                'id' => 'canonical_tag',
                'name' => 'Canonical Tag',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Canonical URL set: " . mb_substr($parsed['canonical'], 0, 80),
            ];
        }

        return [
            'id' => 'canonical_tag',
            'name' => 'Canonical Tag',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No canonical tag found — add <link rel="canonical"> to prevent duplicate content',
        ];
    }
}
