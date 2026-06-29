<?php
declare(strict_types=1);

namespace OptimAI\SEO;

/**
 * HeadingAnalyzer checks headings presence, count, and structure.
 */
class HeadingAnalyzer
{
    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    public function checkSingleH1(array $parsed): array
    {
        $maxDed = 8;
        $warnDed = 4;
        $h1Count = count($parsed['h1_tags']);

        if ($h1Count === 1) {
            return [
                'id' => 'single_h1',
                'name' => 'Single H1 Tag',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Exactly 1 H1 tag found: '" . mb_substr($parsed['h1_tags'][0], 0, 60) . "'",
            ];
        }

        if ($h1Count === 0) {
            return [
                'id' => 'single_h1',
                'name' => 'Single H1 Tag',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No H1 tag found — every page should have exactly one H1',
            ];
        }

        return [
            'id' => 'single_h1',
            'name' => 'Single H1 Tag',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($warnDed),
            'status' => 'warning',
            'deduction' => $warnDed,
            'detail' => "$h1Count H1 tags found — ideally use only one H1 per page",
        ];
    }

    public function checkH1MirrorsTitle(array $parsed): array
    {
        $maxDed = 5;

        if (empty($parsed['title']) || empty($parsed['h1_tags'])) {
            return [
                'id' => 'h1_mirrors_title',
                'name' => 'H1 Mirrors Title',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'Missing title or H1 — cannot compare',
            ];
        }

        $titleWords = array_map('strtolower', preg_split('/\s+/', $parsed['title'], -1, PREG_SPLIT_NO_EMPTY));
        $h1Words = array_map('strtolower', preg_split('/\s+/', $parsed['h1_tags'][0], -1, PREG_SPLIT_NO_EMPTY));

        if (empty($titleWords) || empty($h1Words)) {
            return [
                'id' => 'h1_mirrors_title',
                'name' => 'H1 Mirrors Title',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'Title or H1 is empty',
            ];
        }

        $overlap = array_intersect($titleWords, $h1Words);
        $overlapPct = count($overlap) / max(count($titleWords), 1) * 100;

        if ($overlapPct > 60) {
            return [
                'id' => 'h1_mirrors_title',
                'name' => 'H1 Mirrors Title',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => round($overlapPct) . '% word overlap between H1 and title',
            ];
        }

        return [
            'id' => 'h1_mirrors_title',
            'name' => 'H1 Mirrors Title',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Only ' . round($overlapPct) . '% word overlap between H1 and title (need >60%)',
        ];
    }

    public function checkH2Present(array $parsed): array
    {
        $maxDed = 5;

        if (count($parsed['h2_tags']) >= 1) {
            return [
                'id' => 'h2_present',
                'name' => 'H2 Tags Present',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => count($parsed['h2_tags']) . ' H2 tag(s) found',
            ];
        }

        return [
            'id' => 'h2_present',
            'name' => 'H2 Tags Present',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No H2 tags found — use H2 tags to structure content',
        ];
    }

    public function checkHeaderHierarchy(array $parsed): array
    {
        $maxDed = 4;
        $order = $parsed['heading_order'];

        if (empty($order)) {
            return [
                'id' => 'header_hierarchy',
                'name' => 'Header Hierarchy',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'warning',
                'deduction' => $maxDed,
                'detail' => 'No headings found to check hierarchy',
            ];
        }

        $levels = array_column($order, 'level');
        $skipped = false;

        for ($i = 1; $i < count($levels); $i++) {
            if ($levels[$i] > $levels[$i - 1] + 1) {
                $skipped = true;
                break;
            }
        }

        if (!$skipped) {
            return [
                'id' => 'header_hierarchy',
                'name' => 'Header Hierarchy',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Heading hierarchy is correct — no levels skipped',
            ];
        }

        return [
            'id' => 'header_hierarchy',
            'name' => 'Header Hierarchy',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'warning',
            'deduction' => $maxDed,
            'detail' => 'Heading level skipped (e.g., H1→H3 without H2)',
        ];
    }
}
