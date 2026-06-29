<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * URLManager Class
 * Responsible for validating, cleaning, normalizing, and filtering URLs.
 */
class URLManager
{
    /**
     * Processes all extracted links and filters out non-internal/invalid links.
     */
    public function processLinks(string $baseURL, array $links): array
    {
        $cleanLinks = [];

        foreach ($links as $link) {
            if (!$this->isValid($link)) {
                continue;
            }

            $absolute = $this->makeAbsolute($baseURL, $link);

            if (!$this->isInternal($baseURL, $absolute)) {
                continue;
            }

            $absolute = $this->normalize($absolute);
            $cleanLinks[] = $absolute;
        }

        return array_values(array_unique($cleanLinks));
    }

    private function isValid(string $url): bool
    {
        $url = trim($url);

        if ($url === "") {
            return false;
        }
        if ($url === "#") {
            return false;
        }
        if (str_starts_with($url, "#")) {
            return false;
        }
        if (str_starts_with($url, "javascript:")) {
            return false;
        }
        if (str_starts_with($url, "mailto:")) {
            return false;
        }
        if (str_starts_with($url, "tel:")) {
            return false;
        }

        return true;
    }

    private function makeAbsolute(string $baseURL, string $url): string
    {
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        $base = parse_url($baseURL);
        $scheme = $base["scheme"] ?? 'https';
        $host = $base["host"] ?? '';

        if (strpos($url, '//') === 0) {
            return $scheme . ':' . $url;
        }

        if (str_starts_with($url, "/")) {
            return $scheme . "://" . $host . $url;
        }

        $basePath = isset($base["path"]) ? dirname((string)$base["path"]) : "/";
        if ($basePath === '\\' || $basePath === '.') {
            $basePath = '/';
        }

        $resolved = $basePath . "/" . $url;
        $resolved = $this->resolveRelativePath($resolved);

        return $scheme . "://" . $host . $resolved;
    }

    private function resolveRelativePath(string $path): string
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

    private function isInternal(string $baseURL, string $url): bool
    {
        $baseHost = parse_url($baseURL, PHP_URL_HOST);
        $urlHost = parse_url($url, PHP_URL_HOST);

        return strtolower((string)$baseHost) === strtolower((string)$urlHost);
    }

    private function normalize(string $url): string
    {
        $url = strtok($url, "#");
        return rtrim((string)$url, "/");
    }
}
