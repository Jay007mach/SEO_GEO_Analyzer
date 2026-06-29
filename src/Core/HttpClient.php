<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * Basic HTTP client wrapper around cURL.
 */
class HttpClient
{
    private array $defaultOptions;

    public function __construct(array $defaultOptions = [])
    {
        $this->defaultOptions = $defaultOptions + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_USERAGENT      => 'OptimAIBot/1.0 (SEO+GEO Analyzer)',
        ];
    }

    /**
     * Send a GET request.
     */
    public function get(string $url): Response
    {
        $ch = curl_init();
        $options = $this->defaultOptions;
        $options[CURLOPT_URL] = $url;
        $options[CURLOPT_HEADER] = true;

        curl_setopt_array($ch, $options);

        $startTime = microtime(true);
        $response = curl_exec($ch);
        $timeMs = round((microtime(true) - $startTime) * 1000, 2);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            return new Response(0, '', [], $error, $timeMs);
        }

        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        $headerText = substr((string) $response, 0, $headerSize);
        $body = substr((string) $response, $headerSize);

        $headers = [];
        foreach (explode("\r\n", $headerText) as $line) {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
        }

        return new Response($statusCode, $body, $headers, null, $timeMs);
    }
}
