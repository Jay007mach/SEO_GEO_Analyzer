<?php
declare(strict_types=1);

namespace OptimAI\Helpers;

use OptimAI\Core\URLNormalizer;

/**
 * URL parsing and manipulation helper.
 * Thin facade delegating to Core\URLNormalizer.
 */
class URLHelper
{
    /**
     * Extract domain from URL.
     */
    public static function extractDomain(string $url): string
    {
        return URLNormalizer::extractDomain($url);
    }

    /**
     * Extract base URL (scheme + host).
     */
    public static function extractBaseUrl(string $url): string
    {
        return URLNormalizer::extractBaseUrl($url);
    }
}
