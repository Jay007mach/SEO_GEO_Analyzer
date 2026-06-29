<?php
declare(strict_types=1);

namespace OptimAI\SEO;

/**
 * SEO Analyzer — coordinates the modular sub-analyzers (Meta, Heading, Canonical, Image, Link).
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
        $this->metaAnalyzer = new MetaAnalyzer();
        $this->headingAnalyzer = new HeadingAnalyzer();
        $this->canonicalAnalyzer = new CanonicalAnalyzer();
        $this->imageAnalyzer = new ImageAnalyzer();
        $this->linkAnalyzer = new LinkAnalyzer();
    }

    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    /**
     * Run all 21 SEO checks.
     */
    public function analyze(array $parsed, array $mainResult, array $robotsResult, array $sitemapResult): array
    {
        $checks = [];

        // Meta Analyzer checks
        $checks[] = $this->metaAnalyzer->checkTitleExists($parsed);
        $checks[] = $this->metaAnalyzer->checkTitleLength($parsed);
        $checks[] = $this->metaAnalyzer->checkTitleFrontloaded($parsed);
        $checks[] = $this->metaAnalyzer->checkMetaDescription($parsed);
        $checks[] = $this->metaAnalyzer->checkDescriptionLength($parsed);
        $checks[] = $this->metaAnalyzer->checkDescriptionCTA($parsed);

        // Heading Analyzer checks
        $checks[] = $this->headingAnalyzer->checkSingleH1($parsed);
        $checks[] = $this->headingAnalyzer->checkH1MirrorsTitle($parsed);
        $checks[] = $this->headingAnalyzer->checkH2Present($parsed);
        $checks[] = $this->headingAnalyzer->checkHeaderHierarchy($parsed);

        // Sub-delegated checks or local structural checks
        $checks[] = $this->checkUrlStructure($mainResult);
        $checks[] = $this->checkHttps($mainResult);

        // Image Analyzer checks
        $checks[] = $this->imageAnalyzer->checkImageAltText($parsed);
        $checks[] = $this->imageAnalyzer->checkWebpImages($parsed);

        // Canonical Analyzer checks
        $checks[] = $this->canonicalAnalyzer->checkCanonicalTag($parsed);

        // Extra checks
        $checks[] = $this->checkJsonLdSchema($parsed);
        $checks[] = $this->linkAnalyzer->checkInternalLinks($parsed);
        $checks[] = $this->checkWordCount($parsed);
        $checks[] = $this->checkRobotsAccessible($robotsResult);
        $checks[] = $this->checkSitemapAccessible($sitemapResult);
        $checks[] = $this->checkMobileViewport($parsed);

        return $checks;
    }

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
                    'id' => 'url_structure',
                    'name' => 'URL Structure',
                    'category' => 'SEO',
                    'severity' => $this->makeSeverity($maxDed),
                    'status' => 'fail',
                    'deduction' => $maxDed,
                    'detail' => "URL contains random alphanumeric segment: '$seg'",
                ];
            }
        }

        return [
            'id' => 'url_structure',
            'name' => 'URL Structure',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'pass',
            'deduction' => 0,
            'detail' => 'URL structure is clean and readable',
        ];
    }

    private function checkHttps(array $mainResult): array
    {
        $maxDed = 10;
        $url = $mainResult['final_url'];

        if (strpos($url, 'https://') === 0) {
            return [
                'id' => 'https_ssl',
                'name' => 'HTTPS / SSL',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Site is served over HTTPS',
            ];
        }

        return [
            'id' => 'https_ssl',
            'name' => 'HTTPS / SSL',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Site is not served over HTTPS — SSL certificate needed',
        ];
    }

    private function checkJsonLdSchema(array $parsed): array
    {
        $maxDed = 7;

        if (!empty($parsed['json_ld'])) {
            $types = implode(', ', $parsed['schema_types']);
            return [
                'id' => 'json_ld_schema',
                'name' => 'JSON-LD Schema',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'JSON-LD schema found. Types: ' . ($types ?: 'unspecified'),
            ];
        }

        return [
            'id' => 'json_ld_schema',
            'name' => 'JSON-LD Schema',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No JSON-LD structured data found — add schema markup',
        ];
    }

    private function checkWordCount(array $parsed): array
    {
        $maxDed = 5;

        if ($parsed['word_count'] >= 300) {
            return [
                'id' => 'word_count',
                'name' => 'Word Count',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => $parsed['word_count'] . ' words — adequate content length',
            ];
        }

        return [
            'id' => 'word_count',
            'name' => 'Word Count',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => $parsed['word_count'] . ' words — aim for at least 300',
        ];
    }

    private function checkRobotsAccessible(array $robotsResult): array
    {
        $maxDed = 5;

        if ($robotsResult['status'] === 200) {
            return [
                'id' => 'robots_accessible',
                'name' => 'robots.txt Accessible',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'robots.txt is accessible (HTTP 200)',
            ];
        }

        return [
            'id' => 'robots_accessible',
            'name' => 'robots.txt Accessible',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'robots.txt returned HTTP ' . $robotsResult['status'],
        ];
    }

    private function checkSitemapAccessible(array $sitemapResult): array
    {
        $maxDed = 5;

        if ($sitemapResult['status'] === 200) {
            return [
                'id' => 'sitemap_accessible',
                'name' => 'sitemap.xml Accessible',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'sitemap.xml is accessible (HTTP 200)',
            ];
        }

        return [
            'id' => 'sitemap_accessible',
            'name' => 'sitemap.xml Accessible',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'sitemap.xml returned HTTP ' . $sitemapResult['status'],
        ];
    }

    private function checkMobileViewport(array $parsed): array
    {
        $maxDed = 4;

        if ($parsed['viewport']) {
            return [
                'id' => 'mobile_viewport',
                'name' => 'Mobile Viewport',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Mobile viewport meta tag is set',
            ];
        }

        return [
            'id' => 'mobile_viewport',
            'name' => 'Mobile Viewport',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No viewport meta tag — add <meta name="viewport" content="width=device-width, initial-scale=1">',
        ];
    }
}
