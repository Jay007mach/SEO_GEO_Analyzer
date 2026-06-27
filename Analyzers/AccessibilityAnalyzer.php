<?php
declare(strict_types=1);

namespace Analyzers;

use Analyzers\Interfaces\AnalyzerInterface;

class AccessibilityAnalyzer implements AnalyzerInterface
{
    /**
     * Run all 3 accessibility checks.
     *
     * @param mixed ...$args [$parsed]
     * @return array
     */
    public function analyze(...$args): array
    {
        [$parsed] = $args;

        return [
            $this->checkImgAltCoverage($parsed),
            $this->checkFormLabels($parsed),
            $this->checkIconAria($parsed),
        ];
    }

    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    private function checkImgAltCoverage(array $parsed): array
    {
        $maxDed = 15;
        $warnDed = 8;
        $imgCount = $parsed['image_count'] ?? 0;

        if ($imgCount === 0) {
            return [
                'id' => 'img_alt_coverage', 'name' => 'Image Alt Coverage', 'category' => 'Accessibility',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'No images on page — auto pass',
            ];
        }

        $ratio = ($parsed['images_with_alt'] ?? 0) / $imgCount;

        if ($ratio >= 0.9) {
            return [
                'id' => 'img_alt_coverage', 'name' => 'Image Alt Coverage', 'category' => 'Accessibility',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => round($ratio * 100) . '% images have alt text (' . ($parsed['images_with_alt'] ?? 0) . '/' . $imgCount . ')',
            ];
        }

        if ($ratio >= 0.7) {
            return [
                'id' => 'img_alt_coverage', 'name' => 'Image Alt Coverage', 'category' => 'Accessibility',
                'severity' => $this->makeSeverity($warnDed), 'status' => 'warning',
                'deduction' => $warnDed, 'detail' => round($ratio * 100) . '% images have alt text — aim for ≥90%',
            ];
        }

        return [
            'id' => 'img_alt_coverage', 'name' => 'Image Alt Coverage', 'category' => 'Accessibility',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'Only ' . round($ratio * 100) . '% images have alt text — need ≥90% for accessibility',
        ];
    }

    private function checkFormLabels(array $parsed): array
    {
        $maxDed = 10;
        $inputs = $parsed['form_inputs'] ?? [];

        if (empty($inputs)) {
            return [
                'id' => 'form_labels', 'name' => 'Form Input Labels', 'category' => 'Accessibility',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'No form inputs found — auto pass',
            ];
        }

        $unlabeled = 0;
        foreach ($inputs as $input) {
            if (!($input['has_label'] ?? false) && !($input['has_aria'] ?? false)) {
                $unlabeled++;
            }
        }

        if ($unlabeled === 0) {
            return [
                'id' => 'form_labels', 'name' => 'Form Input Labels', 'category' => 'Accessibility',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'All ' . count($inputs) . ' form input(s) have labels or ARIA attributes',
            ];
        }

        return [
            'id' => 'form_labels', 'name' => 'Form Input Labels', 'category' => 'Accessibility',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => "$unlabeled of " . count($inputs) . " form input(s) missing labels and ARIA attributes",
        ];
    }

    private function checkIconAria(array $parsed): array
    {
        $maxDed = 5;
        $count = $parsed['buttons_no_text'] ?? 0;

        if ($count === 0) {
            return [
                'id' => 'icon_aria', 'name' => 'Icon Link Accessibility', 'category' => 'Accessibility',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'All buttons and links have visible text or ARIA labels',
            ];
        }

        return [
            'id' => 'icon_aria', 'name' => 'Icon Link Accessibility', 'category' => 'Accessibility',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => "$count button(s)/link(s) have no visible text or aria-label",
        ];
    }
}
