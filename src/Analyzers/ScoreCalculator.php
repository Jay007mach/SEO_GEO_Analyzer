<?php
/*
--------------------------------------------------
Score Calculator

Purpose:
Computes deduction-based scores per category,
applies GEO cap rule, calculates weighted overall
score, and assigns letter grades.
--------------------------------------------------
*/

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
        $seoChecks,
        $geoChecks,
        $securityChecks,
        $accessibilityChecks,
        $bestPracticeChecks
    ) {

        $scores = [];

        $scores['seo'] = $this->computeCategory($seoChecks);
        $scores['geo'] = $this->computeCategory($geoChecks);
        $scores['security'] = $this->computeCategory($securityChecks);
        $scores['accessibility'] = $this->computeCategory($accessibilityChecks);
        $scores['best_practices'] = $this->computeCategory($bestPracticeChecks);

        // GEO CAP RULE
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

        $weighted = 0;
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
     * Compute score for a single category.
     * Start at 100, subtract deductions.
     */
    private function computeCategory($checks)
    {

        $score = 100;
        $totalDeductions = 0;

        foreach ($checks as $check) {

            if ($check['status'] === 'fail') {
                $totalDeductions += $check['deduction'];
            } elseif ($check['status'] === 'warning') {
                $totalDeductions += $check['deduction'];
            }
            // pass = 0 deduction

        }

        $score = $score - $totalDeductions;

        // Clamp to [0, 100]
        $score = max(0, min(100, $score));

        return [
            'score'      => $score,
            'grade'      => $this->getGrade($score),
            'deductions' => $totalDeductions,
        ];

    }

    /**
     * Convert numeric score to letter grade.
     */
    private function getGrade($score)
    {
        if ($score >= 90) return 'A';
        if ($score >= 75) return 'B';
        if ($score >= 55) return 'C';
        if ($score >= 35) return 'D';
        return 'F';
    }

    /**
     * Detect CMS from HTML content and headers.
     *
     * @param string $html
     * @param array  $headers
     * @return string CMS name or "Unknown"
     */
    public static function detectCMS($html, $headers)
    {

        $htmlLower = strtolower($html);
        $headerStr = strtolower(json_encode($headers));

        // WordPress
        if (strpos($htmlLower, 'wp-content') !== false
            || strpos($htmlLower, 'wp-includes') !== false
            || strpos($htmlLower, 'wordpress') !== false) {
            return 'WordPress';
        }

        // Shopify
        if (strpos($htmlLower, 'cdn.shopify.com') !== false
            || strpos($htmlLower, 'shopify') !== false) {
            return 'Shopify';
        }

        // Wix
        if (strpos($htmlLower, 'wix.com') !== false
            || strpos($htmlLower, 'wixsite') !== false
            || strpos($htmlLower, '_wix_') !== false) {
            return 'Wix';
        }

        // Squarespace
        if (strpos($htmlLower, 'squarespace') !== false
            || strpos($htmlLower, 'static1.squarespace.com') !== false) {
            return 'Squarespace';
        }

        // Webflow
        if (strpos($htmlLower, 'webflow') !== false
            || strpos($htmlLower, 'assets.website-files.com') !== false) {
            return 'Webflow';
        }

        // Framer
        if (strpos($htmlLower, 'framer') !== false
            || strpos($htmlLower, 'framerusercontent.com') !== false) {
            return 'Framer';
        }

        // Next.js
        if (strpos($htmlLower, '__next') !== false
            || strpos($htmlLower, '_next/static') !== false
            || strpos($htmlLower, 'next.js') !== false) {
            return 'Next.js';
        }

        // Ghost
        if (strpos($htmlLower, 'ghost') !== false
            && (strpos($htmlLower, 'ghost-') !== false
                || strpos($headerStr, 'ghost') !== false)) {
            return 'Ghost';
        }

        // Drupal
        if (strpos($htmlLower, 'drupal') !== false
            || strpos($htmlLower, 'sites/default/files') !== false
            || strpos($headerStr, 'drupal') !== false) {
            return 'Drupal';
        }

        return 'Unknown';

    }

}
