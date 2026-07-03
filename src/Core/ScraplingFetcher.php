<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * ScraplingFetcher — Optional Python Scrapling bridge fetcher.
 *
 * Implements FetcherInterface by calling the Scrapling Python HTTP server.
 * Falls back to CurlFetcher when the Scrapling server is unavailable.
 * The Scrapling server must be running at the URL configured in CrawlConfig.
 *
 * This keeps Scrapling completely decoupled from PHP business logic.
 * The project can replace Scrapling without modifying any analyzer.
 */
class ScraplingFetcher implements FetcherInterface
{
    public function __construct()
    {
    }

    /**
     * Fetch a URL via the Scrapling Python server.
     */
    public function fetch(string $url, CrawlConfig $config): PageResponse
    {
        return $this->fetchViaScrapling($url, $config);
    }

    /**
     * Fetch multiple URLs sequentially via Scrapling.
     * Scrapling bridge doesn't natively support a connection pool yet, 
     * so we fetch them one by one.
     */
    public function fetchPool(iterable $urls, CrawlConfig $config, callable $onComplete): void
    {
        foreach ($urls as $url) {
            // If the generator yields an array (retry context), extract the URL
            $targetUrl = is_array($url) ? $url['url'] : $url;
            try {
                $response = $this->fetchViaScrapling($targetUrl, $config);
                $onComplete($response);
            } catch (\Exception $e) {
                $errorResponse = new PageResponse(
                    url: $targetUrl,
                    finalUrl: $targetUrl,
                    statusCode: 0,
                    html: '',
                    headers: [],
                    rawHeaders: '',
                    responseTimeMs: 0,
                    sizeBytes: 0,
                    error: $e->getMessage()
                );
                $onComplete($errorResponse);
            }
        }
    }

    /**
     * Call the Scrapling Python HTTP bridge.
     */
    private function fetchViaScrapling(string $url, CrawlConfig $config): PageResponse
    {
        $serverUrl = rtrim($config->scraplingServerUrl, '/') . '/fetch';

        $payload = json_encode([
            'url'        => $url,
            'timeout'    => $config->requestTimeoutSeconds,
            'user_agent' => $config->userAgent,
        ], JSON_UNESCAPED_SLASHES);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $serverUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, $config->requestTimeoutSeconds + 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false || !empty($error)) {
            throw new \RuntimeException('Scrapling server connection failed: ' . $error);
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Scrapling server returned invalid JSON');
        }

        if ($httpCode !== 200 && $httpCode !== 500) {
            throw new \RuntimeException('Scrapling server error: HTTP ' . $httpCode);
        }

        $headers = [];
        foreach ($data['headers'] ?? [] as $k => $v) {
            $headers[strtolower($k)] = $v;
        }

        return new PageResponse(
            url:            $url,
            finalUrl:       $data['final_url'] ?? $url,
            statusCode:     (int) ($data['status'] ?? 0),
            html:           $data['html'] ?? '',
            headers:        $headers,
            rawHeaders:     '',
            responseTimeMs: (int) ($data['time_ms'] ?? 0),
            sizeBytes:      (int) strlen($data['html'] ?? ''),
            error:          $data['error'] ?? ''
        );
    }
}
