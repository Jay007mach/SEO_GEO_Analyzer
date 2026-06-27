<?php
/*
--------------------------------------------------
Downloader Class (Extended)

Purpose:
Single cURL wrapper with header capture,
connect timeout, timing, and gzip support.
--------------------------------------------------
*/

require_once __DIR__ . '/../../config/config.php';

class Downloader
{

    public function download($url)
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
            $rawHeaders = substr($response, 0, $headerSize);
            $html = substr($response, $headerSize);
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
    private function parseHeaders($raw)
    {

        $headers = [];

        if (empty($raw)) {
            return $headers;
        }

        // Split into individual header blocks (handling redirects)
        $blocks = preg_split('/\r\n\r\n/', $raw);

        // Use the last non-empty block (final response headers)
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

            // Skip HTTP status line
            if (preg_match('/^HTTP\//', $line)) {
                continue;
            }

            $parts = explode(':', $line, 2);
            $key = strtolower(trim($parts[0]));
            $value = isset($parts[1]) ? trim($parts[1]) : '';

            // Handle multiple values for same header (e.g., Set-Cookie)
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
