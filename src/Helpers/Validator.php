<?php
declare(strict_types=1);

namespace OptimAI\Helpers;

/**
 * Validation utilities.
 */
class Validator
{
    /**
     * Validate URL format.
     */
    public static function isValidUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Block internal, loopback, or private IPs (SSRF protection).
     */
    public static function isSafeUrl(string $url): bool
    {
        $parsed = parse_url($url);
        $scheme = strtolower($parsed['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parsed['host'] ?? '');
        if (in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true)) {
            return false;
        }

        if (preg_match('/^169\.254\./', $host)) {
            return false;
        }

        if (
            preg_match('/^10\./', $host) ||
            preg_match('/^172\.(1[6-9]|2\d|3[01])\./', $host) ||
            preg_match('/^192\.168\./', $host)
        ) {
            return false;
        }

        return true;
    }

    /**
     * Detect CMS from HTML content and headers.
     */
    public static function detectCMS(string $html, array $headers): string
    {
        $htmlLower = strtolower($html);
        $headerStr = strtolower((string)json_encode($headers));

        if (strpos($htmlLower, 'wp-content') !== false
            || strpos($htmlLower, 'wp-includes') !== false
            || strpos($htmlLower, 'wordpress') !== false) {
            return 'WordPress';
        }

        if (strpos($htmlLower, 'cdn.shopify.com') !== false
            || strpos($htmlLower, 'shopify') !== false) {
            return 'Shopify';
        }

        if (strpos($htmlLower, 'wix.com') !== false
            || strpos($htmlLower, 'wixsite') !== false
            || strpos($htmlLower, '_wix_') !== false) {
            return 'Wix';
        }

        if (strpos($htmlLower, 'squarespace') !== false
            || strpos($htmlLower, 'static1.squarespace.com') !== false) {
            return 'Squarespace';
        }

        if (strpos($htmlLower, 'webflow') !== false
            || strpos($htmlLower, 'assets.website-files.com') !== false) {
            return 'Webflow';
        }

        if (strpos($htmlLower, 'framer') !== false
            || strpos($htmlLower, 'framerusercontent.com') !== false) {
            return 'Framer';
        }

        if (strpos($htmlLower, '__next') !== false
            || strpos($htmlLower, '_next/static') !== false
            || strpos($htmlLower, 'next.js') !== false) {
            return 'Next.js';
        }

        if (strpos($htmlLower, 'ghost') !== false
            && (strpos($htmlLower, 'ghost-') !== false
                || strpos($headerStr, 'ghost') !== false)) {
            return 'Ghost';
        }

        if (strpos($htmlLower, 'drupal') !== false
            || strpos($htmlLower, 'sites/default/files') !== false
            || strpos($headerStr, 'drupal') !== false) {
            return 'Drupal';
        }

        return 'Unknown';
    }
}
