<?php
declare(strict_types=1);

namespace OptimAI\SEO;

use OptimAI\Core\WebsiteContext;

/**
 * SEO Analyzer — coordinates modular sub-analyzers and multi-page checks.
 *
 * Accepts a WebsiteContext built from a multi-page crawl. Existing single-page
 * checks operate on homepage parsed data; new checks analyze site-wide data.
 */
class SEOAnalyzer
{
    private MetaAnalyzer $metaAnalyzer;
    private HeadingAnalyzer $headingAnalyzer;
    private CanonicalAnalyzer $canonicalAnalyzer;
    private ImageAnalyzer $imageAnalyzer;
    private LinkAnalyzer $linkAnalyzer;

    public function __construct()
    {
        $this->metaAnalyzer      = new MetaAnalyzer();
        $this->headingAnalyzer   = new HeadingAnalyzer();
        $this->canonicalAnalyzer = new CanonicalAnalyzer();
        $this->imageAnalyzer     = new ImageAnalyzer();
        $this->linkAnalyzer      = new LinkAnalyzer();
    }

    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    /**
     * Run all SEO checks using WebsiteContext.
     */
    public function analyze(WebsiteContext $ctx, array $robotsResult, array $sitemapResult): array
    {
        $parsed     = $ctx->homepageParsed;
        $mainResult = [
            'final_url'        => $ctx->homepageFinalUrl,
            'response_time_ms' => $ctx->homepageResponseTimeMs,
            'size_bytes'       => $ctx->homepageSizeBytes,
            'html'             => $ctx->homepageHtml,
        ];

        $checks = [];

        // ── Homepage Meta checks ──
        $checks[] = $this->metaAnalyzer->checkTitleExists($parsed);
        $checks[] = $this->metaAnalyzer->checkTitleLength($parsed);
        $checks[] = $this->metaAnalyzer->checkTitleFrontloaded($parsed);
        $checks[] = $this->metaAnalyzer->checkMetaDescription($parsed);
        $checks[] = $this->metaAnalyzer->checkDescriptionLength($parsed);
        $checks[] = $this->metaAnalyzer->checkDescriptionCTA($parsed);

        // ── Homepage Heading checks ──
        $checks[] = $this->headingAnalyzer->checkSingleH1($parsed);
        $checks[] = $this->headingAnalyzer->checkH1MirrorsTitle($parsed);
        $checks[] = $this->headingAnalyzer->checkH2Present($parsed);
        $checks[] = $this->headingAnalyzer->checkHeaderHierarchy($parsed);

        // ── Structural checks ──
        $checks[] = $this->checkUrlStructure($mainResult);
        $checks[] = $this->checkHttps($mainResult);

        // ── Homepage Image checks ──
        $checks[] = $this->imageAnalyzer->checkImageAltText($parsed);
        $checks[] = $this->imageAnalyzer->checkWebpImages($parsed);

        // ── Canonical check ──
        $checks[] = $this->canonicalAnalyzer->checkCanonicalTag($parsed);

        // ── Schema / content checks ──
        $checks[] = $this->checkJsonLdSchema($ctx);
        $checks[] = $this->linkAnalyzer->checkInternalLinks($parsed);
        $checks[] = $this->checkWordCount($parsed);
        $checks[] = $this->checkRobotsAccessible($robotsResult);
        $checks[] = $this->checkSitemapAccessible($sitemapResult);
        $checks[] = $this->checkMobileViewport($parsed);

        // ── Multi-page checks (new) ──
        if ($ctx->pagesCrawled > 1) {
            $checks[] = $this->checkDuplicateTitles($ctx);
            $checks[] = $this->checkDuplicateDescriptions($ctx);
            $checks[] = $this->checkH1CoverageAcrossPages($ctx);
            $checks[] = $this->checkOrphanPages($ctx);
            $checks[] = $this->checkPageDepth($ctx);
        }

        return $checks;
    }

    // ── Existing checks (unchanged logic) ──

    private function checkUrlStructure(array $mainResult): array
    {
        $maxDed = 5;
        $url = $mainResult['final_url'];
        $path = parse_url($url, PHP_URL_PATH) ?: '';

        if (preg_match('/[a-z0-9]{6,}/i', basename($path), $matches)) {
            $seg = $matches[0];
            $hasDigit = preg_match('/\d/', $seg);
            $hasAlpha = preg_match('/[a-zA-Z]/', $seg);

            if ($hasDigit && $hasAlpha) {
                return [
                    'id' => 'url_structure', 'name' => 'URL Structure', 'category' => 'SEO',
                    'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
                    'deduction' => $maxDed,
                    'detail' => "URL contains random alphanumeric segment: '$seg'",
                ];
            }
        }

        return [
            'id' => 'url_structure', 'name' => 'URL Structure', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
            'deduction' => 0, 'detail' => 'URL structure is clean and readable',
        ];
    }

    private function checkHttps(array $mainResult): array
    {
        $maxDed = 10;
        $url = $mainResult['final_url'];

        if (strpos($url, 'https://') === 0) {
            return [
                'id' => 'https_ssl', 'name' => 'HTTPS / SSL', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Site is served over HTTPS',
            ];
        }

        return [
            'id' => 'https_ssl', 'name' => 'HTTPS / SSL', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Site is not served over HTTPS — SSL certificate needed',
        ];
    }

    private function checkJsonLdSchema(WebsiteContext $ctx): array
    {
        $maxDed = 7;

        // Check across all pages, not just homepage
        if (!empty($ctx->allJsonLd)) {
            $types = implode(', ', $ctx->allSchemaTypes);
            return [
                'id' => 'json_ld_schema', 'name' => 'JSON-LD Schema', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => 'JSON-LD schema found across site. Types: ' . ($types ?: 'unspecified'),
            ];
        }

        return [
            'id' => 'json_ld_schema', 'name' => 'JSON-LD Schema', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No JSON-LD structured data found on any crawled page — add schema markup',
        ];
    }

    private function checkWordCount(array $parsed): array
    {
        $maxDed = 5;
        if ($parsed['word_count'] >= 300) {
            return [
                'id' => 'word_count', 'name' => 'Word Count', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => $parsed['word_count'] . ' words — adequate content length',
            ];
        }
        return [
            'id' => 'word_count', 'name' => 'Word Count', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => $parsed['word_count'] . ' words — aim for at least 300',
        ];
    }

    private function checkRobotsAccessible(array $robotsResult): array
    {
        $maxDed = 5;
        if ($robotsResult['status'] === 200) {
            return [
                'id' => 'robots_accessible', 'name' => 'robots.txt Accessible', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'robots.txt is accessible (HTTP 200)',
            ];
        }
        return [
            'id' => 'robots_accessible', 'name' => 'robots.txt Accessible', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'robots.txt returned HTTP ' . $robotsResult['status'],
        ];
    }

    private function checkSitemapAccessible(array $sitemapResult): array
    {
        $maxDed = 5;
        if ($sitemapResult['status'] === 200) {
            return [
                'id' => 'sitemap_accessible', 'name' => 'sitemap.xml Accessible', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'sitemap.xml is accessible (HTTP 200)',
            ];
        }
        return [
            'id' => 'sitemap_accessible', 'name' => 'sitemap.xml Accessible', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'sitemap.xml returned HTTP ' . $sitemapResult['status'],
        ];
    }

    private function checkMobileViewport(array $parsed): array
    {
        $maxDed = 4;
        if ($parsed['viewport']) {
            return [
                'id' => 'mobile_viewport', 'name' => 'Mobile Viewport', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Mobile viewport meta tag is set',
            ];
        }
        return [
            'id' => 'mobile_viewport', 'name' => 'Mobile Viewport', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No viewport meta tag — add <meta name="viewport" content="width=device-width, initial-scale=1">',
        ];
    }

    // ── New multi-page checks ──

    private function checkDuplicateTitles(WebsiteContext $ctx): array
    {
        $maxDed = 6;
        $duplicates = $ctx->duplicateTitles;

        if (empty($duplicates)) {
            return [
                'id' => 'duplicate_titles', 'name' => 'Duplicate Titles', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => 'No duplicate titles found across ' . $ctx->pagesCrawled . ' crawled pages',
            ];
        }

        $count = count($duplicates);
        return [
            'id' => 'duplicate_titles', 'name' => 'Duplicate Titles', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "$count duplicate title(s) found across pages — each page should have a unique title",
        ];
    }

    private function checkDuplicateDescriptions(WebsiteContext $ctx): array
    {
        $maxDed = 5;
        $duplicates = $ctx->duplicateDescriptions;

        if (empty($duplicates)) {
            return [
                'id' => 'duplicate_descriptions', 'name' => 'Duplicate Descriptions', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => 'No duplicate meta descriptions found across ' . $ctx->pagesCrawled . ' crawled pages',
            ];
        }

        $count = count($duplicates);
        return [
            'id' => 'duplicate_descriptions', 'name' => 'Duplicate Descriptions', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "$count duplicate description(s) found — each page should have a unique meta description",
        ];
    }

    private function checkH1CoverageAcrossPages(WebsiteContext $ctx): array
    {
        $maxDed = 5;
        $missing = count($ctx->pagesWithoutH1);

        if ($missing === 0) {
            return [
                'id' => 'h1_coverage', 'name' => 'H1 Coverage Across Pages', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => 'All ' . $ctx->pagesCrawled . ' crawled pages have H1 tags',
            ];
        }

        return [
            'id' => 'h1_coverage', 'name' => 'H1 Coverage Across Pages', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "$missing of {$ctx->pagesCrawled} page(s) missing H1 tags",
        ];
    }

    private function checkOrphanPages(WebsiteContext $ctx): array
    {
        $maxDed = 4;
        $orphans = count($ctx->orphanPages);

        if ($orphans === 0) {
            return [
                'id' => 'orphan_pages', 'name' => 'Orphan Pages', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => 'No orphan pages detected — all pages are interlinked',
            ];
        }

        return [
            'id' => 'orphan_pages', 'name' => 'Orphan Pages', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "$orphans page(s) not linked from any other crawled page",
        ];
    }

    private function checkPageDepth(WebsiteContext $ctx): array
    {
        $maxDed = 3;
        $deepPages = 0;

        foreach ($ctx->pageDepths as $url => $depth) {
            if ($depth > 3) {
                $deepPages++;
            }
        }

        if ($deepPages === 0) {
            return [
                'id' => 'page_depth', 'name' => 'Page Depth', 'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => 'All pages are within 3 clicks of homepage',
            ];
        }

        return [
            'id' => 'page_depth', 'name' => 'Page Depth', 'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "$deepPages page(s) are more than 3 clicks from homepage — flatten site structure",
        ];
    }
}
