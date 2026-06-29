<?php
declare(strict_types=1);

namespace OptimAI\Reporting;

/**
 * Score Calculator
 * Computes deduction-based scores per category, applies GEO cap rule, and assigns grades.
 */
class ScoreCalculator
{
    /**
     * Calculate scores for all categories and overall.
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

        // GEO CAP RULE
        if ($scores['seo']['score'] < 40) {
            $cap = $scores['seo']['score'] + 15;
            $scores['geo']['score'] = min($scores['geo']['score'], $cap);
            $scores['geo']['grade'] = $this->getGrade($scores['geo']['score']);
        }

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

    private function computeCategory(array $checks): array
    {
        $score = 100;
        $totalDeductions = 0;

        foreach ($checks as $check) {
            if ($check['status'] === 'fail' || $check['status'] === 'warning') {
                $totalDeductions += $check['deduction'];
            }
        }

        $score = $score - $totalDeductions;
        $score = max(0, min(100, $score));

        return [
            'score'      => $score,
            'grade'      => $this->getGrade($score),
            'deductions' => $totalDeductions,
        ];
    }

    private function getGrade(int $score): string
    {
        if ($score >= 90) return 'A';
        if ($score >= 75) return 'B';
        if ($score >= 55) return 'C';
        if ($score >= 35) return 'D';
        return 'F';
    }
}
