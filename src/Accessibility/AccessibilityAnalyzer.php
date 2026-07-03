<?php
declare(strict_types=1);

namespace OptimAI\Accessibility;

use OptimAI\Core\WebsiteContext;

/**
 * Accessibility Analyzer — 3 Checks.
 * Uses aggregated site-wide data from WebsiteContext for image alt,
 * form labels, and icon link accessibility checks.
 */
class AccessibilityAnalyzer
{
    /**
     * Run all 3 accessibility checks using WebsiteContext.
     */
    public function analyze(WebsiteContext $ctx): array
    {
        $checks = [];

        $checks[] = $this->checkImgAltCoverage($ctx);
        $checks[] = $this->checkFormLabels($ctx);
        $checks[] = $this->checkIconAria($ctx);

        return $checks;
    }

    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    private function checkImgAltCoverage(WebsiteContext $ctx): array
    {
        $maxDed = 15;
        $warnDed = 8;

        // Use site-wide aggregated image data
        $imageCount   = $ctx->totalImages;
        $imagesWithAlt = $ctx->totalImagesWithAlt;

        if ($imageCount === 0) {
            return [
                'id' => 'img_alt_coverage', 'name' => 'Image Alt Coverage',
                'category' => 'Accessibility', 'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass', 'deduction' => 0,
                'detail' => 'No images found across ' . $ctx->pagesCrawled . ' crawled pages — auto pass',
            ];
        }

        $ratio = $imagesWithAlt / $imageCount;

        if ($ratio >= 0.9) {
            return [
                'id' => 'img_alt_coverage', 'name' => 'Image Alt Coverage',
                'category' => 'Accessibility', 'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass', 'deduction' => 0,
                'detail' => round($ratio * 100) . '% images have alt text (' . $imagesWithAlt . '/' . $imageCount . ' across site)',
            ];
        }

        if ($ratio >= 0.7) {
            return [
                'id' => 'img_alt_coverage', 'name' => 'Image Alt Coverage',
                'category' => 'Accessibility', 'severity' => $this->makeSeverity($warnDed),
                'status' => 'warning', 'deduction' => $warnDed,
                'detail' => round($ratio * 100) . '% images have alt text across site — aim for ≥90%',
            ];
        }

        return [
            'id' => 'img_alt_coverage', 'name' => 'Image Alt Coverage',
            'category' => 'Accessibility', 'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail', 'deduction' => $maxDed,
            'detail' => 'Only ' . round($ratio * 100) . '% images have alt text across site — need ≥90% for accessibility',
        ];
    }

    private function checkFormLabels(WebsiteContext $ctx): array
    {
        $maxDed = 10;

        // Use site-wide aggregated form input data
        $totalInputs = $ctx->totalFormInputs;
        $unlabeled   = $ctx->totalUnlabeledInputs;

        if ($totalInputs === 0) {
            return [
                'id' => 'form_labels', 'name' => 'Form Input Labels',
                'category' => 'Accessibility', 'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass', 'deduction' => 0,
                'detail' => 'No form inputs found across site — auto pass',
            ];
        }

        if ($unlabeled === 0) {
            return [
                'id' => 'form_labels', 'name' => 'Form Input Labels',
                'category' => 'Accessibility', 'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass', 'deduction' => 0,
                'detail' => "All $totalInputs form input(s) across site have labels or ARIA attributes",
            ];
        }

        return [
            'id' => 'form_labels', 'name' => 'Form Input Labels',
            'category' => 'Accessibility', 'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail', 'deduction' => $maxDed,
            'detail' => "$unlabeled of $totalInputs form input(s) across site missing labels and ARIA attributes",
        ];
    }

    private function checkIconAria(WebsiteContext $ctx): array
    {
        $maxDed = 5;

        // Use site-wide aggregated button data
        $buttonsNoText = $ctx->totalButtonsNoText;

        if ($buttonsNoText === 0) {
            return [
                'id' => 'icon_aria', 'name' => 'Icon Link Accessibility',
                'category' => 'Accessibility', 'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass', 'deduction' => 0,
                'detail' => 'All buttons and links across site have visible text or ARIA labels',
            ];
        }

        return [
            'id' => 'icon_aria', 'name' => 'Icon Link Accessibility',
            'category' => 'Accessibility', 'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail', 'deduction' => $maxDed,
            'detail' => $buttonsNoText . ' button(s)/link(s) across site have no visible text or aria-label',
        ];
    }
}
