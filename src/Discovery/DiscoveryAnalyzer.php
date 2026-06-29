<?php
declare(strict_types=1);

namespace OptimAI\Discovery;

/**
 * Coordinates Robots, Sitemap, and LLMS file discovery.
 */
class DiscoveryAnalyzer
{
    private RobotsAnalyzer $robotsAnalyzer;
    private SitemapAnalyzer $sitemapAnalyzer;
    private LLMSAnalyzer $llmsAnalyzer;

    public function __construct()
    {
        $this->robotsAnalyzer = new RobotsAnalyzer();
        $this->sitemapAnalyzer = new SitemapAnalyzer();
        $this->llmsAnalyzer = new LLMSAnalyzer();
    }

    public function analyze(array $fetchResults): array
    {
        $robots = $this->robotsAnalyzer->analyze($fetchResults['robots']);
        $sitemap = $this->sitemapAnalyzer->analyze($fetchResults['sitemap']);
        $llms = $this->llmsAnalyzer->analyze($fetchResults['llms'], $fetchResults['llms_full']);

        return [
            'robots' => $robots,
            'sitemap' => $sitemap,
            'llms' => $llms,
        ];
    }
}
