<?php
declare(strict_types=1);

namespace OptimAI\Discovery;

/**
 * Sitemap Analyzer (Fixed)
 * Parses sitemap.xml to extract URLs and type.
 */
class SitemapAnalyzer
{
    /**
     * Analyze sitemap from pre-fetched data.
     *
     * @param array $fetchResult Result from ParallelFetcher for sitemap key
     * @return array
     */
    public function analyze(array $fetchResult): array
    {
        $result = [
            'exists' => false,
            'parseable' => false,
            'status' => $fetchResult['status'],
            'url' => $fetchResult['url'],
            'type' => '',
            'total_urls' => 0,
            'urls' => [],
        ];

        if ($fetchResult['status'] != 200 || empty($fetchResult['html'])) {
            return $result;
        }

        $result['exists'] = true;

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($fetchResult['html']);
        libxml_clear_errors();

        if (!$xml) {
            return $result;
        }

        $result['parseable'] = true;

        if (isset($xml->url)) {
            $result['type'] = 'urlset';
            foreach ($xml->url as $url) {
                $loc = (string) $url->loc;
                $result['urls'][] = $loc;
            }
        } elseif (isset($xml->sitemap)) {
            $result['type'] = 'sitemapindex';
            foreach ($xml->sitemap as $map) {
                $loc = (string) $map->loc;
                $result['urls'][] = $loc;
            }
        }

        $result['total_urls'] = count($result['urls']);

        return $result;
    }
}
