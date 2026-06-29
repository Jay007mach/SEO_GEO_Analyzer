<?php
declare(strict_types=1);

namespace OptimAI\Generators;

/**
 * Generates XML Sitemaps.
 */
class SitemapGenerator
{
    public function generate(array $urls): string
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>');
        foreach ($urls as $urlInfo) {
            $urlNode = $xml->addChild('url');
            $urlNode->addChild('loc', htmlspecialchars($urlInfo['loc']));
            if (isset($urlInfo['lastmod'])) {
                $urlNode->addChild('lastmod', $urlInfo['lastmod']);
            }
            if (isset($urlInfo['changefreq'])) {
                $urlNode->addChild('changefreq', $urlInfo['changefreq']);
            }
            if (isset($urlInfo['priority'])) {
                $urlNode->addChild('priority', (string) $urlInfo['priority']);
            }
        }
        return (string) $xml->asXML();
    }
}
