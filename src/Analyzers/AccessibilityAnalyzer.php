<?php
/*
--------------------------------------------------
Accessibility Analyzer — 3 Checks

Purpose:
Checks basic accessibility compliance for
image alt coverage, form labels, and icon links.
--------------------------------------------------
*/

class AccessibilityAnalyzer
{

    /**
     * Run all 3 accessibility checks.
     *
     * @param array $parsed Output of Parser::parse()
     * @return array Array of check objects
     */
    public function analyze($parsed)
    {

        $checks = [];

        // 1. Image Alt Coverage
        $checks[] = $this->checkImgAltCoverage($parsed);

        // 2. Form Input Labels
        $checks[] = $this->checkFormLabels($parsed);

        // 3. Icon Link Accessibility
        $checks[] = $this->checkIconAria($parsed);

        return $checks;

    }

    private function makeSeverity($deduction)
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    private function checkImgAltCoverage($parsed)
    {
        $maxDed = 15;
        $warnDed = 8;

        // No images = auto pass
        if ($parsed['image_count'] === 0) {
            return [
                'id'        => 'img_alt_coverage',
                'name'      => 'Image Alt Coverage',
                'category'  => 'Accessibility',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'No images on page — auto pass',
            ];
        }

        $ratio = $parsed['images_with_alt'] / $parsed['image_count'];

        if ($ratio >= 0.9) {
            return [
                'id'        => 'img_alt_coverage',
                'name'      => 'Image Alt Coverage',
                'category'  => 'Accessibility',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => round($ratio * 100) . '% images have alt text (' . $parsed['images_with_alt'] . '/' . $parsed['image_count'] . ')',
            ];
        }

        if ($ratio >= 0.7) {
            return [
                'id'        => 'img_alt_coverage',
                'name'      => 'Image Alt Coverage',
                'category'  => 'Accessibility',
                'severity'  => $this->makeSeverity($warnDed),
                'status'    => 'warning',
                'deduction' => $warnDed,
                'detail'    => round($ratio * 100) . '% images have alt text — aim for ≥90%',
            ];
        }

        return [
            'id'        => 'img_alt_coverage',
            'name'      => 'Image Alt Coverage',
            'category'  => 'Accessibility',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'Only ' . round($ratio * 100) . '% images have alt text — need ≥90% for accessibility',
        ];
    }

    private function checkFormLabels($parsed)
    {
        $maxDed = 10;
        $inputs = $parsed['form_inputs'];

        if (empty($inputs)) {
            return [
                'id'        => 'form_labels',
                'name'      => 'Form Input Labels',
                'category'  => 'Accessibility',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'No form inputs found — auto pass',
            ];
        }

        $unlabeled = 0;
        foreach ($inputs as $input) {
            if (!$input['has_label'] && !$input['has_aria']) {
                $unlabeled++;
            }
        }

        if ($unlabeled === 0) {
            return [
                'id'        => 'form_labels',
                'name'      => 'Form Input Labels',
                'category'  => 'Accessibility',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'All ' . count($inputs) . ' form input(s) have labels or ARIA attributes',
            ];
        }

        return [
            'id'        => 'form_labels',
            'name'      => 'Form Input Labels',
            'category'  => 'Accessibility',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => "$unlabeled of " . count($inputs) . " form input(s) missing labels and ARIA attributes",
        ];
    }

    private function checkIconAria($parsed)
    {
        $maxDed = 5;

        if ($parsed['buttons_no_text'] === 0) {
            return [
                'id'        => 'icon_aria',
                'name'      => 'Icon Link Accessibility',
                'category'  => 'Accessibility',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'All buttons and links have visible text or ARIA labels',
            ];
        }

        return [
            'id'        => 'icon_aria',
            'name'      => 'Icon Link Accessibility',
            'category'  => 'Accessibility',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => $parsed['buttons_no_text'] . ' button(s)/link(s) have no visible text or aria-label',
        ];
    }

}
