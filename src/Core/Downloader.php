<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * Downloader Class (Extended)
 * Single cURL wrapper with header capture, connect timeout, timing, and gzip support.
 */
class Downloader
{
    public function download(string $url): array
    {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, FETCH_TIMEOUT);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, CONNECT_TIMEOUT);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_USERAGENT, USER_AGENT);

        $response = curl_exec($ch);

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $totalTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
        $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $downloadSize = curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
        $error = curl_error($ch);

        curl_close($ch);

        $rawHeaders = '';
        $html = '';

        if ($response !== false) {
            $rawHeaders = substr((string)$response, 0, $headerSize);
            $html = substr((string)$response, $headerSize);
        }

        $headers = $this->parseHeaders($rawHeaders);

        return [
            'status' => (int) $status,
            'html' => $html ?: '',
            'headers' => $headers,
            'raw_headers' => $rawHeaders,
            'error' => $error ?: '',
            'url' => $url,
            'final_url' => $finalUrl ?: $url,
            'response_time_ms' => (int) round($totalTime * 1000),
            'size_bytes' => (int) $downloadSize,
        ];
    }

    /**
     * Parse raw HTTP headers into lowercase associative array.
     * Handles multiple Set-Cookie headers by storing them as an array.
     */
    private function parseHeaders(string $raw): array
    {
        $headers = [];

        if (empty($raw)) {
            return $headers;
        }

        $blocks = preg_split('/\r\n\r\n/', $raw);
        $lastBlock = '';
        foreach (array_reverse($blocks) as $block) {
            if (trim($block) !== '') {
                $lastBlock = $block;
                break;
            }
        }

        $lines = preg_split('/\r\n/', $lastBlock);

        foreach ($lines as $line) {
            $line = trim($line);

            if (empty($line) || strpos($line, ':') === false) {
                continue;
            }

            if (preg_match('/^HTTP\//', $line)) {
                continue;
            }

            $parts = explode(':', $line, 2);
            $key = strtolower(trim($parts[0]));
            $value = isset($parts[1]) ? trim($parts[1]) : '';

            if ($key === 'set-cookie') {
                if (!isset($headers[$key])) {
                    $headers[$key] = [];
                }
                $headers[$key][] = $value;
            } else {
                $headers[$key] = $value;
            }
        }

        return $headers;
    }
}
