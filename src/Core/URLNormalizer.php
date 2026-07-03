<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * URLNormalizer — Reusable URL normalization utility.
 *
 * Handles relative-to-absolute resolution, fragment stripping, query parameter
 * cleanup, trailing slash normalization, duplicate slash removal, and deduplication.
 * Consolidates logic previously scattered across Parser and WebsiteContextBuilder.
 */
class URLNormalizer
{
    /**
     * Tracking/session query parameters to strip during normalization.
     */
    private const STRIP_PARAMS = [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
        'gclid', 'fbclid', 'msclkid', 'session', 'sid', 'phpsessid',
        'ref', '_ga', '_gl', 'mc_cid', 'mc_eid',
    ];

    /**
     * Normalize a URL: strip fragments, clean query params, fix slashes.
     */
    public static function normalize(string $url): string
    {
        // Strip fragment
        $url = strtok($url, '#') ?: $url;

        $parsed = parse_url($url);
        if ($parsed === false || empty($parsed['host'])) {
            return $url;
        }

        $scheme = strtolower($parsed['scheme'] ?? 'https');
        $host   = strtolower($parsed['host']);
        $path   = $parsed['path'] ?? '/';

        // Remove duplicate slashes in path
        $path = preg_replace('#/+#', '/', $path);

        // Normalize trailing slash: keep for root, remove for others
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        // Clean query parameters
        $query = '';
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $params);
            foreach (self::STRIP_PARAMS as $strip) {
                unset($params[strtolower($strip)]);
                unset($params[$strip]);
            }
            if (!empty($params)) {
                ksort($params);
                $query = '?' . http_build_query($params);
            }
        }

        return $scheme . '://' . $host . $path . $query;
    }

    /**
     * Resolve a potentially relative URL against a base page URL.
     */
    public static function makeAbsolute(string $url, string $baseUrl): string
    {
        $url = trim($url);

        if (empty($url)) {
            return '';
        }

        // Already absolute
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        // Protocol-relative
        if (strpos($url, '//') === 0) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
            return $scheme . ':' . $url;
        }

        $base = parse_url($baseUrl);
        $scheme = $base['scheme'] ?? 'https';
        $host   = $base['host'] ?? '';

        // Absolute path
        if (strpos($url, '/') === 0) {
            return $scheme . '://' . $host . $url;
        }

        // Relative path
        $basePath = isset($base['path']) ? dirname((string)$base['path']) : '/';
        if ($basePath === '\\' || $basePath === '.') {
            $basePath = '/';
        }

        $resolved = $basePath . '/' . $url;
        $resolved = self::resolvePathSegments($resolved);

        return $scheme . '://' . $host . $resolved;
    }

    /**
     * Extract base URL (scheme + host) from any URL.
     */
    public static function extractBaseUrl(string $url): string
    {
        $parsed = parse_url($url);
        $scheme = $parsed['scheme'] ?? 'https';
        $host   = $parsed['host'] ?? '';
        return $scheme . '://' . $host;
    }

    /**
     * Extract domain (host without www.) from any URL.
     */
    public static function extractDomain(string $url): string
    {
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?: '');
        return preg_replace('/^www\./i', '', $host);
    }

    /**
     * Check if a URL is internal relative to a base domain.
     */
    public static function isInternal(string $url, string $baseDomain): bool
    {
        $urlDomain = self::extractDomain($url);
        $baseDomain = strtolower(preg_replace('/^www\./i', '', $baseDomain));
        return $urlDomain === $baseDomain;
    }

    /**
     * Check if a URL should be skipped during crawling.
     */
    public static function shouldSkip(string $href): bool
    {
        $href = trim($href);
        if (empty($href) || $href === '#') {
            return true;
        }
        if (strpos($href, '#') === 0) {
            return true;
        }
        if (stripos($href, 'javascript:') === 0) {
            return true;
        }
        if (stripos($href, 'mailto:') === 0) {
            return true;
        }
        if (stripos($href, 'tel:') === 0) {
            return true;
        }
        if (stripos($href, 'data:') === 0) {
            return true;
        }
        return false;
    }

    /**
     * Resolve ../ and ./ path segments.
     */
    public static function resolvePathSegments(string $path): string
    {
        $parts = explode('/', $path);
        $resolved = [];

        foreach ($parts as $part) {
            if ($part === '.' || $part === '') {
                if (empty($resolved)) {
                    $resolved[] = '';
                }
                continue;
            }
            if ($part === '..') {
                if (count($resolved) > 1) {
                    array_pop($resolved);
                }
            } else {
                $resolved[] = $part;
            }
        }

        $result = implode('/', $resolved);
        if (strpos($result, '/') !== 0) {
            $result = '/' . $result;
        }

        return $result;
    }
}
