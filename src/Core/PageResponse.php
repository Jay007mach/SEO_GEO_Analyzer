<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * PageResponse — Structured HTTP response from a single page fetch.
 *
 * Replaces the loosely-typed associative arrays previously returned by ParallelFetcher.
 * Every fetcher implementation must return this object.
 */
class PageResponse
{
    public string $url;
    public string $finalUrl;
    public int $statusCode;
    public string $html;
    public array $headers;
    public string $rawHeaders;
    public int $responseTimeMs;
    public int $sizeBytes;
    public string $error;

    public function __construct(
        string $url,
        string $finalUrl = '',
        int $statusCode = 0,
        string $html = '',
        array $headers = [],
        string $rawHeaders = '',
        int $responseTimeMs = 0,
        int $sizeBytes = 0,
        string $error = ''
    ) {
        $this->url            = $url;
        $this->finalUrl       = $finalUrl ?: $url;
        $this->statusCode     = $statusCode;
        $this->html           = $html;
        $this->headers        = $headers;
        $this->rawHeaders     = $rawHeaders;
        $this->responseTimeMs = $responseTimeMs;
        $this->sizeBytes      = $sizeBytes;
        $this->error          = $error;
    }

    /**
     * Check if the response represents a successful fetch.
     */
    public function isSuccess(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 400 && empty($this->error);
    }

    /**
     * Check if the response is an HTML page (not XML, JSON, etc.).
     */
    public function isHtml(): bool
    {
        $contentType = $this->headers['content-type'] ?? '';
        return stripos($contentType, 'text/html') !== false
            || empty($contentType)
            || stripos($contentType, 'application/xhtml') !== false;
    }

    /**
     * Convert to the legacy array format for backward compatibility.
     */
    public function toArray(): array
    {
        return [
            'status'           => $this->statusCode,
            'html'             => $this->html,
            'headers'          => $this->headers,
            'raw_headers'      => $this->rawHeaders,
            'error'            => $this->error,
            'url'              => $this->url,
            'final_url'        => $this->finalUrl,
            'response_time_ms' => $this->responseTimeMs,
            'size_bytes'       => $this->sizeBytes,
        ];
    }
}
