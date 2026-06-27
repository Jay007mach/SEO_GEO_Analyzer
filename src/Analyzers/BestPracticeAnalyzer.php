<?php
/*
--------------------------------------------------
Best Practice Analyzer — 7 Checks

Purpose:
Checks general web best practices including
response time, caching, image formats, DOM size,
charset, language, and mixed content.
--------------------------------------------------
*/

class BestPracticeAnalyzer
{

    /**
     * Run all 7 best practice checks.
     *
     * @param array $parsed     Output of Parser::parse()
     * @param array $mainResult Fetch result for the main page
     * @param array $headers    Lowercase associative headers
     * @return array Array of check objects
     */
    public function analyze($parsed, $mainResult, $headers)
    {

        $checks = [];

        // 1. Response Time
        $checks[] = $this->checkResponseTime($mainResult);

        // 2. Cache-Control
        $checks[] = $this->checkCacheControl($headers);

        // 3. WEBP Format
        $checks[] = $this->checkWebpFormat($parsed);

        // 4. DOM Size
        $checks[] = $this->checkDomSize($mainResult);

        // 5. Charset Declared
        $checks[] = $this->checkCharset($parsed);

        // 6. Language Attribute
        $checks[] = $this->checkLangAttribute($parsed);

        // 7. No Mixed Content
        $checks[] = $this->checkMixedContent($mainResult);

        return $checks;

    }

    private function makeSeverity($deduction)
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    private function checkResponseTime($mainResult)
    {
        $maxDed = 10;
        $warnDed = 5;
        $time = $mainResult['response_time_ms'];

        if ($time < 1000) {
            return [
                'id'        => 'response_time',
                'name'      => 'Response Time',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => "Response time: {$time}ms — fast",
            ];
        }

        if ($time < 2000) {
            return [
                'id'        => 'response_time',
                'name'      => 'Response Time',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($warnDed),
                'status'    => 'warning',
                'deduction' => $warnDed,
                'detail'    => "Response time: {$time}ms — could be faster (aim for <1000ms)",
            ];
        }

        return [
            'id'        => 'response_time',
            'name'      => 'Response Time',
            'category'  => 'Best Practices',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => "Response time: {$time}ms — too slow (aim for <1000ms)",
        ];
    }

    private function checkCacheControl($headers)
    {
        $maxDed = 8;

        if (isset($headers['cache-control']) && !empty($headers['cache-control'])) {
            $value = strtolower($headers['cache-control']);
            if (strpos($value, 'no-store') !== false) {
                return [
                    'id'        => 'cache_control',
                    'name'      => 'Cache-Control Header',
                    'category'  => 'Best Practices',
                    'severity'  => $this->makeSeverity($maxDed),
                    'status'    => 'fail',
                    'deduction' => $maxDed,
                    'detail'    => 'Cache-Control is set to no-store — prevents caching',
                ];
            }

            return [
                'id'        => 'cache_control',
                'name'      => 'Cache-Control Header',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Cache-Control: ' . $headers['cache-control'],
            ];
        }

        return [
            'id'        => 'cache_control',
            'name'      => 'Cache-Control Header',
            'category'  => 'Best Practices',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No Cache-Control header found — set caching policy for better performance',
        ];
    }

    private function checkWebpFormat($parsed)
    {
        $maxDed = 8;

        if ($parsed['image_count'] === 0) {
            return [
                'id'        => 'webp_format',
                'name'      => 'WEBP Images Used',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'No images on page — auto pass',
            ];
        }

        if ($parsed['webp_count'] > 0) {
            return [
                'id'        => 'webp_format',
                'name'      => 'WEBP Images Used',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => $parsed['webp_count'] . ' WEBP image(s) detected — good for performance',
            ];
        }

        return [
            'id'        => 'webp_format',
            'name'      => 'WEBP Images Used',
            'category'  => 'Best Practices',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No WEBP images — convert images to WEBP for 25-35% smaller file sizes',
        ];
    }

    private function checkDomSize($mainResult)
    {
        $maxDed = 5;
        $warnDed = 3;
        $html = $mainResult['html'];
        $tagCount = substr_count($html, '<');

        if ($tagCount < 1000) {
            return [
                'id'        => 'dom_size',
                'name'      => 'DOM Size',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => "~$tagCount HTML tags — lightweight DOM",
            ];
        }

        if ($tagCount < 1500) {
            return [
                'id'        => 'dom_size',
                'name'      => 'DOM Size',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($warnDed),
                'status'    => 'warning',
                'deduction' => $warnDed,
                'detail'    => "~$tagCount HTML tags — moderately large DOM",
            ];
        }

        return [
            'id'        => 'dom_size',
            'name'      => 'DOM Size',
            'category'  => 'Best Practices',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => "~$tagCount HTML tags — DOM is too large, may slow rendering",
        ];
    }

    private function checkCharset($parsed)
    {
        $maxDed = 5;

        if ($parsed['charset'] !== null && !empty($parsed['charset'])) {
            return [
                'id'        => 'charset_declared',
                'name'      => 'Charset Declared',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Charset declared: ' . $parsed['charset'],
            ];
        }

        return [
            'id'        => 'charset_declared',
            'name'      => 'Charset Declared',
            'category'  => 'Best Practices',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No charset declaration — add <meta charset="UTF-8">',
        ];
    }

    private function checkLangAttribute($parsed)
    {
        $maxDed = 5;

        if ($parsed['lang'] !== null && !empty($parsed['lang'])) {
            return [
                'id'        => 'lang_attribute',
                'name'      => 'Language Attribute',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Language attribute set: ' . $parsed['lang'],
            ];
        }

        return [
            'id'        => 'lang_attribute',
            'name'      => 'Language Attribute',
            'category'  => 'Best Practices',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No lang attribute on <html> — add lang="en" or appropriate language code',
        ];
    }

    private function checkMixedContent($mainResult)
    {
        $maxDed = 10;
        $finalUrl = $mainResult['final_url'];
        $html = $mainResult['html'];

        // Only check if served over HTTPS
        if (strpos($finalUrl, 'https://') !== 0) {
            return [
                'id'        => 'no_mixed_content',
                'name'      => 'No Mixed Content',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Site not on HTTPS — mixed content check not applicable',
            ];
        }

        // Check for http:// in src or href attributes
        $hasMixed = preg_match('/(src|href)\s*=\s*["\']http:\/\//i', $html);

        if (!$hasMixed) {
            return [
                'id'        => 'no_mixed_content',
                'name'      => 'No Mixed Content',
                'category'  => 'Best Practices',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'No mixed content detected — all resources use HTTPS',
            ];
        }

        return [
            'id'        => 'no_mixed_content',
            'name'      => 'No Mixed Content',
            'category'  => 'Best Practices',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'Mixed content detected — HTTP resources loaded on HTTPS page',
        ];
    }

}
