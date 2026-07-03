<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * SitemapParser
 * 
 * Fetches and parses sitemap.xml and sitemap.xml.gz files.
 * Recursively follows sitemap index files.
 * Returns a flat array of URLs.
 */
class SitemapParser
{
    private FetcherInterface $fetcher;

    public function __construct(FetcherInterface $fetcher)
    {
        $this->fetcher = $fetcher;
    }

    /**
     * Parses a sitemap or sitemap index and returns all contained URLs.
     * 
     * @param string $url The sitemap URL
     * @param CrawlConfig $config
     * @param int $maxDepth Prevent infinite recursion in malicious sitemap indexes
     * @return array<string> List of URLs
     */
    public function parse(string $url, CrawlConfig $config, int $maxDepth = 3): array
    {
        if ($maxDepth < 0) {
            return [];
        }

        try {
            $response = $this->fetcher->fetch($url, $config);
            if (!$response->isSuccess() || empty($response->html)) {
                return [];
            }

            $content = $response->html;

            // Handle gzip
            if (preg_match('/\.gz$/i', $url) || (isset($response->headers['content-encoding']) && strpos($response->headers['content-encoding'], 'gzip') !== false)) {
                $decoded = @gzdecode($content);
                if ($decoded !== false) {
                    $content = $decoded;
                }
            }

            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($content);
            libxml_clear_errors();

            if ($xml === false) {
                return [];
            }

            $urls = [];

            // Check if it's a sitemap index
            if ($xml->getName() === 'sitemapindex') {
                $sitemapsToFetch = [];
                foreach ($xml->sitemap as $sitemap) {
                    $loc = (string) $sitemap->loc;
                    if (!empty($loc)) {
                        $sitemapsToFetch[$loc] = $loc;
                    }
                }

                foreach ($sitemapsToFetch as $sitemapUrl) {
                    $subUrls = $this->parse($sitemapUrl, $config, $maxDepth - 1);
                    $urls = array_merge($urls, $subUrls);
                }

            } elseif ($xml->getName() === 'urlset') {
                foreach ($xml->url as $urlNode) {
                    $loc = trim((string) $urlNode->loc);
                    if (!empty($loc)) {
                        $urls[] = $loc;
                    }
                }
            }

            return array_values(array_unique($urls));

        } catch (\Exception $e) {
            return [];
        }
    }
}
