<?php
/*
--------------------------------------------------
Sitemap Analyzer (Fixed)

Purpose:
Parses sitemap.xml to extract URLs and type.

Fix: Set exists=true BEFORE XML parse attempt.
     Added parseable field.
--------------------------------------------------
*/

class SitemapAnalyzer
{

    /**
     * Analyze sitemap from pre-fetched data.
     *
     * @param array $fetchResult Result from ParallelFetcher for sitemap key
     * @return array
     */
    public function analyze($fetchResult)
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

        // FIX: Set exists = true BEFORE attempting XML parse
        $result['exists'] = true;

        libxml_use_internal_errors(true);

        $xml = simplexml_load_string($fetchResult['html']);

        libxml_clear_errors();

        if (!$xml) {
            // exists is true but parseable is false
            return $result;
        }

        // XML parsed successfully
        $result['parseable'] = true;

        // Normal Sitemap (urlset)
        if (isset($xml->url)) {

            $result['type'] = 'urlset';

            foreach ($xml->url as $url) {

                $loc = (string) $url->loc;

                $result['urls'][] = $loc;

            }

        }

        // Sitemap Index
        elseif (isset($xml->sitemap)) {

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
