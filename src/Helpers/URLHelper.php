<?php
declare(strict_types=1);

namespace OptimAI\Helpers;

/**
 * URL parsing and manipulation helper.
 */
class URLHelper
{
    /**
     * Extract domain from URL.
     */
    public static function extractDomain(string $url): string
    {
        $parsed = parse_url($url);
        $host = $parsed['host'] ?? '';
        return preg_replace('/^www\./i', '', $host);
    }

    /**
     * Extract base URL (scheme + host).
     */
    public static function extractBaseUrl(string $url): string
    {
        $parsed = parse_url($url);
        $scheme = $parsed['scheme'] ?? 'https';
        $host = $parsed['host'] ?? '';
        return $scheme . '://' . $host;
    }
}
