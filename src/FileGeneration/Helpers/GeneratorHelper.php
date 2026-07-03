<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Helpers;

use OptimAI\Core\URLNormalizer;

/**
 * GeneratorHelper
 *
 * Shared, stateless helper methods reused across every file generator.
 * Centralizing this logic avoids duplicated normalization/validation
 * code between RobotsGenerator, SitemapGenerator, LlmsTxtGenerator,
 * OrganizationSchemaGenerator and ProductSchemaGenerator.
 */
final class GeneratorHelper
{
    /**
     * Normalize a URL using the core URLNormalizer.
     * Returns an empty string if the URL cannot be parsed.
     */
    public static function normalizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        $normalized = URLNormalizer::normalize($url);

        return self::validateUrl($normalized) ? $normalized : '';
    }

    /**
     * Normalize a site-relative path: single leading slash, collapsed
     * duplicate slashes, no scheme/host, trimmed whitespace.
     */
    public static function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#/+#', '/', $path) ?? $path;

        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        $lower = strtolower($path);
        if (str_contains($lower, 'http://') || str_contains($lower, 'https://')) {
            return '';
        }

        return $path;
    }

    /**
     * Validate that a string is a well-formed absolute URL.
     */
    public static function validateUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        return in_array(strtolower((string) $scheme), ['http', 'https'], true);
    }

    /**
     * Validate a site-relative path used in robots directives.
     */
    public static function validatePath(string $path): bool
    {
        if ($path === '' || $path[0] !== '/') {
            return false;
        }

        return !preg_match('/\s/', $path);
    }

    /**
     * Remove duplicate values while preserving deterministic order.
     */
    public static function removeDuplicates(array $items): array
    {
        return array_values(array_unique($items));
    }

    /**
     * Sort an array of strings deterministically (stable, case-sensitive).
     */
    public static function sortOutput(array $items): array
    {
        sort($items);
        return $items;
    }

    /**
     * Drop empty, null, or non-string entries from an array.
     */
    public static function filterInvalidEntries(array $items): array
    {
        return array_values(array_filter($items, static function ($item) {
            return is_string($item) && trim($item) !== '';
        }));
    }

    /**
     * Collapse repeated whitespace and trim.
     */
    public static function cleanWhitespace(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    /**
     * Return true when a value is present, non-empty, and not a
     * placeholder commonly left behind by templates (e.g. "example.com").
     */
    public static function isVerifiedValue(mixed $value): bool
    {
        if (is_array($value)) {
            return !empty($value);
        }

        if (!is_string($value)) {
            return $value !== null;
        }

        $value = trim($value);
        if ($value === '') {
            return false;
        }

        $placeholders = [
            'example.com', 'example.org', 'your company', 'company name',
            'your address', 'your@email.com', 'email@example.com',
            'lorem ipsum', 'n/a', 'tbd', 'placeholder',
        ];

        $lower = strtolower($value);
        foreach ($placeholders as $placeholder) {
            if (str_contains($lower, $placeholder)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Merge newly generated directives with a previously existing
     * configuration array, letting verified new data take precedence
     * while preserving keys the new generation did not touch.
     */
    public static function mergeExistingConfiguration(array $existing, array $generated): array
    {
        foreach ($generated as $key => $value) {
            if (self::isVerifiedValue($value)) {
                $existing[$key] = $value;
            }
        }

        return $existing;
    }
}
