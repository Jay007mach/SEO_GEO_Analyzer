<?php
declare(strict_types=1);

namespace Analyzers;

class ScoreCalculator
{
    /**
     * Calculate scores for all categories and overall.
     *
     * @param array $seoChecks
     * @param array $geoChecks
     * @param array $securityChecks
     * @param array $accessibilityChecks
     * @param array $bestPracticeChecks
     * @return array
     */
    public function calculate(
        array $seoChecks,
        array $geoChecks,
        array $securityChecks,
        array $accessibilityChecks,
        array $bestPracticeChecks
    ): array {
        $scores = [];

        $scores['seo'] = $this->computeCategory($seoChecks);
        $scores['geo'] = $this->computeCategory($geoChecks);
        $scores['security'] = $this->computeCategory($securityChecks);
        $scores['accessibility'] = $this->computeCategory($accessibilityChecks);
        $scores['best_practices'] = $this->computeCategory($bestPracticeChecks);

        // GEO CAP RULE: if SEO < 40, cap GEO at SEO + 15
        if ($scores['seo']['score'] < 40) {
            $cap = $scores['seo']['score'] + 15;
            $scores['geo']['score'] = min($scores['geo']['score'], $cap);
            $scores['geo']['grade'] = $this->getGrade($scores['geo']['score']);
        }

        // Weighted overall
        $weights = [
            'seo'            => 0.25,
            'geo'            => 0.25,
            'security'       => 0.20,
            'accessibility'  => 0.15,
            'best_practices' => 0.15,
        ];

        $weighted = 0.0;
        foreach ($weights as $key => $weight) {
            $weighted += $scores[$key]['score'] * $weight;
        }

        $overall = (int) round($weighted);

        $scores['overall'] = [
            'score' => $overall,
            'grade' => $this->getGrade($overall),
        ];

        return $scores;
    }

    /**
     * Compute score for a single category. Start at 100, subtract deductions.
     */
    private function computeCategory(array $checks): array
    {
        $totalDeductions = 0;

        foreach ($checks as $check) {
            if (($check['status'] ?? 'pass') !== 'pass') {
                $totalDeductions += (int) ($check['deduction'] ?? 0);
            }
        }

        $score = max(0, min(100, 100 - $totalDeductions));

        return [
            'score'      => $score,
            'grade'      => $this->getGrade($score),
            'deductions' => $totalDeductions,
        ];
    }

    /**
     * Convert numeric score to letter grade.
     */
    private function getGrade(int $score): string
    {
        if ($score >= 90) return 'A';
        if ($score >= 75) return 'B';
        if ($score >= 55) return 'C';
        if ($score >= 35) return 'D';
        return 'F';
    }

    /**
     * Detect CMS from HTML content and headers.
     */
    public static function detectCMS(string $html, array $headers): string
    {
        $htmlLower = strtolower($html);
        $headerStr = strtolower(json_encode($headers) ?: '');

        if (strpos($htmlLower, 'wp-content') !== false
            || strpos($htmlLower, 'wp-includes') !== false
            || strpos($htmlLower, 'wordpress') !== false) {
            return 'WordPress';
        }
        if (strpos($htmlLower, 'cdn.shopify.com') !== false
            || strpos($htmlLower, 'shopify') !== false) {
            return 'Shopify';
        }
        if (strpos($htmlLower, 'wix.com') !== false
            || strpos($htmlLower, 'wixsite') !== false
            || strpos($htmlLower, '_wix_') !== false) {
            return 'Wix';
        }
        if (strpos($htmlLower, 'squarespace') !== false
            || strpos($htmlLower, 'static1.squarespace.com') !== false) {
            return 'Squarespace';
        }
        if (strpos($htmlLower, 'webflow') !== false
            || strpos($htmlLower, 'assets.website-files.com') !== false) {
            return 'Webflow';
        }
        if (strpos($htmlLower, 'framer') !== false
            || strpos($htmlLower, 'framerusercontent.com') !== false) {
            return 'Framer';
        }
        if (strpos($htmlLower, '__next') !== false
            || strpos($htmlLower, '_next/static') !== false) {
            return 'Next.js';
        }
        if (strpos($htmlLower, 'drupal') !== false
            || strpos($htmlLower, 'sites/default/files') !== false
            || strpos($headerStr, 'drupal') !== false) {
            return 'Drupal';
        }

        return 'Unknown';
    }
}
