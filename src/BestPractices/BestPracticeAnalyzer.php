<?php
declare(strict_types=1);

namespace OptimAI\BestPractices;

use OptimAI\Core\WebsiteContext;

/**
 * Best Practice Analyzer — 7 Checks.
 * Accepts WebsiteContext. Uses homepage data for response time, DOM size,
 * and site-wide aggregated data for image format and mixed content checks.
 */
class BestPracticeAnalyzer
{
    /**
     * Run all 7 best practice checks using WebsiteContext.
     */
    public function analyze(WebsiteContext $ctx): array
    {
        $parsed  = $ctx->homepageParsed;
        $headers = $ctx->homepageHeaders;

        $mainResult = [
            'response_time_ms' => $ctx->homepageResponseTimeMs,
            'html'             => $ctx->homepageHtml,
            'final_url'        => $ctx->homepageFinalUrl,
        ];

        $checks = [];

        $checks[] = $this->checkResponseTime($mainResult);
        $checks[] = $this->checkCacheControl($headers);
        $checks[] = $this->checkWebpFormat($ctx);
        $checks[] = $this->checkDomSize($mainResult);
        $checks[] = $this->checkCharset($parsed);
        $checks[] = $this->checkLangAttribute($parsed);
        $checks[] = $this->checkMixedContent($ctx);

        return $checks;
    }

    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    private function checkResponseTime(array $mainResult): array
    {
        $maxDed = 10;
        $warnDed = 5;
        $time = $mainResult['response_time_ms'];

        if ($time < 1000) {
            return [
                'id' => 'response_time', 'name' => 'Response Time', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => "Response time: {$time}ms — fast",
            ];
        }
        if ($time < 2000) {
            return [
                'id' => 'response_time', 'name' => 'Response Time', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($warnDed), 'status' => 'warning',
                'deduction' => $warnDed,
                'detail' => "Response time: {$time}ms — could be faster (aim for <1000ms)",
            ];
        }
        return [
            'id' => 'response_time', 'name' => 'Response Time', 'category' => 'Best Practices',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "Response time: {$time}ms — too slow (aim for <1000ms)",
        ];
    }

    private function checkCacheControl(array $headers): array
    {
        $maxDed = 8;
        $key = 'cache-control';
        if (isset($headers[$key]) && !empty($headers[$key])) {
            $value = strtolower((string)$headers[$key]);
            if (strpos($value, 'no-store') !== false) {
                return [
                    'id' => 'cache_control', 'name' => 'Cache-Control Header', 'category' => 'Best Practices',
                    'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
                    'deduction' => $maxDed,
                    'detail' => 'Cache-Control is set to no-store — prevents caching',
                ];
            }
            return [
                'id' => 'cache_control', 'name' => 'Cache-Control Header', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Cache-Control: ' . $headers[$key],
            ];
        }
        return [
            'id' => 'cache_control', 'name' => 'Cache-Control Header', 'category' => 'Best Practices',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No Cache-Control header found — set caching policy for better performance',
        ];
    }

    private function checkWebpFormat(WebsiteContext $ctx): array
    {
        $maxDed = 8;

        // Use site-wide image data
        if ($ctx->totalImages === 0) {
            return [
                'id' => 'webp_format', 'name' => 'WEBP Images Used', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'No images found across site — auto pass',
            ];
        }

        if ($ctx->totalWebpImages > 0) {
            return [
                'id' => 'webp_format', 'name' => 'WEBP Images Used', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => $ctx->totalWebpImages . ' WEBP image(s) detected across site — good for performance',
            ];
        }

        return [
            'id' => 'webp_format', 'name' => 'WEBP Images Used', 'category' => 'Best Practices',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No WEBP images across site — convert images to WEBP for 25-35% smaller file sizes',
        ];
    }

    private function checkDomSize(array $mainResult): array
    {
        $maxDed = 5;
        $warnDed = 3;
        $html = $mainResult['html'];
        $tagCount = substr_count($html, '<');

        if ($tagCount < 1000) {
            return [
                'id' => 'dom_size', 'name' => 'DOM Size', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => "~$tagCount HTML tags — lightweight DOM",
            ];
        }
        if ($tagCount < 1500) {
            return [
                'id' => 'dom_size', 'name' => 'DOM Size', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($warnDed), 'status' => 'warning',
                'deduction' => $warnDed, 'detail' => "~$tagCount HTML tags — moderately large DOM",
            ];
        }
        return [
            'id' => 'dom_size', 'name' => 'DOM Size', 'category' => 'Best Practices',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "~$tagCount HTML tags — DOM is too large, may slow rendering",
        ];
    }

    private function checkCharset(array $parsed): array
    {
        $maxDed = 5;
        if ($parsed['charset'] !== null && !empty($parsed['charset'])) {
            return [
                'id' => 'charset_declared', 'name' => 'Charset Declared', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Charset declared: ' . $parsed['charset'],
            ];
        }
        return [
            'id' => 'charset_declared', 'name' => 'Charset Declared', 'category' => 'Best Practices',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No charset declaration — add <meta charset="UTF-8">',
        ];
    }

    private function checkLangAttribute(array $parsed): array
    {
        $maxDed = 5;
        if ($parsed['lang'] !== null && !empty($parsed['lang'])) {
            return [
                'id' => 'lang_attribute', 'name' => 'Language Attribute', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Language attribute set: ' . $parsed['lang'],
            ];
        }
        return [
            'id' => 'lang_attribute', 'name' => 'Language Attribute', 'category' => 'Best Practices',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No lang attribute on <html> — add lang="en" or appropriate language code',
        ];
    }

    private function checkMixedContent(WebsiteContext $ctx): array
    {
        $maxDed = 10;

        // Check mixed content across all crawled pages
        $pagesWithMixed = 0;

        foreach ($ctx->pageData as $url => $parsed) {
            // Get the response for this page if available
            $finalUrl = $url;
            if (strpos($finalUrl, 'https://') !== 0) {
                continue; // not HTTPS, skip
            }

            // Check the HTML from page data for mixed content
            // We check internal links pointing to http://
            foreach ($parsed['internal_links'] ?? [] as $link) {
                if (strpos($link, 'http://') === 0) {
                    $pagesWithMixed++;
                    break;
                }
            }
        }

        // Also check homepage HTML directly for src/href http:// patterns
        $finalUrl = $ctx->homepageFinalUrl;
        $html = $ctx->homepageHtml;

        if (strpos($finalUrl, 'https://') !== 0) {
            return [
                'id' => 'no_mixed_content', 'name' => 'No Mixed Content', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Site not on HTTPS — mixed content check not applicable',
            ];
        }

        $hasMixed = preg_match('/(src|href)\s*=\s*["\']http:\/\//i', $html);

        if (!$hasMixed && $pagesWithMixed === 0) {
            return [
                'id' => 'no_mixed_content', 'name' => 'No Mixed Content', 'category' => 'Best Practices',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0,
                'detail' => 'No mixed content detected across ' . $ctx->pagesCrawled . ' crawled pages',
            ];
        }

        return [
            'id' => 'no_mixed_content', 'name' => 'No Mixed Content', 'category' => 'Best Practices',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Mixed content detected — HTTP resources loaded on HTTPS pages',
        ];
    }
}
