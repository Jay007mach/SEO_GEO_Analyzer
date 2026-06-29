<?php
declare(strict_types=1);

namespace OptimAI\GEO;

/**
 * TwitterCardAnalyzer checks Twitter metadata cards.
 */
class TwitterCardAnalyzer
{
    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    public function checkTwitterCard(array $parsed): array
    {
        $maxDed = 2;
        $hasTwitter = !empty($parsed['twitter_card']) || !empty($parsed['twitter_title']);

        if ($hasTwitter) {
            return [
                'id'        => 'twitter_card',
                'name'      => 'Twitter Card Metadata',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Twitter card tags detected',
            ];
        }

        return [
            'id'        => 'twitter_card',
            'name'      => 'Twitter Card Metadata',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No Twitter Card metadata found',
        ];
    }
}
