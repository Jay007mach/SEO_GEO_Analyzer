<?php
/*
--------------------------------------------------
ParallelFetcher

Purpose:
Uses curl_multi_exec to fetch 5 URLs simultaneously:
main page, robots.txt, sitemap.xml, llms.txt, llms-full.txt
--------------------------------------------------
*/

require_once __DIR__ . '/../../config/config.php';

class ParallelFetcher
{

    /**
     * Fetch all 5 URLs simultaneously.
     *
     * @param string $baseUrl  scheme + host (e.g. https://example.com)
     * @param string $targetUrl The full URL to analyze
     * @return array Keyed: main, robots, sitemap, llms, llms_full
     */
    public function fetchAll($baseUrl, $targetUrl)
    {

        $urls = [
            'main' => $targetUrl,
            'robots' => $baseUrl . '/robots.txt',
            'sitemap' => $baseUrl . '/sitemap.xml',
            'llms' => $baseUrl . '/llms.txt',
            'llms_full' => $baseUrl . '/llms-full.txt',
        ];

        $multiHandle = curl_multi_init();
        $handles = [];

        foreach ($urls as $key => $url) {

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

            $handles[$key] = $ch;
            curl_multi_add_handle($multiHandle, $ch);

        }

        // Execute all requests simultaneously
        $running = null;
        do {
            curl_multi_exec($multiHandle, $running);
            if ($running > 0) {
                curl_multi_select($multiHandle, 1);
            }
        } while ($running > 0);

        // Collect results
        $results = [];

        foreach ($handles as $key => $ch) {

            $response = curl_multi_getcontent($ch);
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $totalTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
            $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $downloadSize = curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
            $error = curl_error($ch);

            $rawHeaders = '';
            $html = '';

            if ($response !== false && $response !== null) {
                $rawHeaders = substr($response, 0, $headerSize);
                $html = substr($response, $headerSize);
            }

            $headers = $this->parseHeaders($rawHeaders);

            $results[$key] = [
                'status' => (int) $status,
                'html' => $html ?: '',
                'headers' => $headers,
                'raw_headers' => $rawHeaders,
                'error' => $error ?: '',
                'url' => $urls[$key],
                'final_url' => $finalUrl ?: $urls[$key],
                'response_time_ms' => (int) round($totalTime * 1000),
                'size_bytes' => (int) $downloadSize,
            ];

            curl_multi_remove_handle($multiHandle, $ch);
            curl_close($ch);

        }

        curl_multi_close($multiHandle);

        return $results;

    }

    /**
     * Extract base URL (scheme + host) from any URL.
     *
     * @param string $url
     * @return string e.g. https://example.com
     */
    public static function extractBaseUrl($url)
    {

        $parsed = parse_url($url);
        $scheme = isset($parsed['scheme']) ? $parsed['scheme'] : 'https';
        $host = isset($parsed['host']) ? $parsed['host'] : '';

        return $scheme . '://' . $host;

    }

    /**
     * Parse raw HTTP headers into lowercase associative array.
     */
    private function parseHeaders($raw)
    {

        $headers = [];

        if (empty($raw)) {
            return $headers;
        }

        // Split into individual header blocks (handling redirects)
        $blocks = preg_split('/\r\n\r\n/', $raw);

        // Use the last non-empty block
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
