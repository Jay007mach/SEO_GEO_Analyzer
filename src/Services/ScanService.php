<?php
declare(strict_types=1);

namespace OptimAI\Services;

use OptimAI\Core\ParallelFetcher;
use OptimAI\Core\Parser;
use OptimAI\Discovery\DiscoveryAnalyzer;
use OptimAI\SEO\SEOAnalyzer;
use OptimAI\GEO\GEOAnalyzer;
use OptimAI\Security\SecurityAnalyzer;
use OptimAI\Accessibility\AccessibilityAnalyzer;
use OptimAI\BestPractices\BestPracticeAnalyzer;
use OptimAI\Reporting\ScoreCalculator;
use OptimAI\Helpers\Validator;

/**
 * ScanService coordinates the entire execution pipeline:
 * URL ➔ Fetch ➔ Parse ➔ Category Analyzers ➔ Calculate Scores ➔ Report.
 */
class ScanService
{
    private ParallelFetcher $fetcher;
    private Parser $parser;
    private DiscoveryAnalyzer $discoveryAnalyzer;
    private SEOAnalyzer $seoAnalyzer;
    private GEOAnalyzer $geoAnalyzer;
    private SecurityAnalyzer $securityAnalyzer;
    private AccessibilityAnalyzer $accessibilityAnalyzer;
    private BestPracticeAnalyzer $bestPracticeAnalyzer;
    private ScoreCalculator $scoreCalculator;

    public function __construct()
    {
        $this->fetcher = new ParallelFetcher();
        $this->parser = new Parser();
        $this->discoveryAnalyzer = new DiscoveryAnalyzer();
        $this->seoAnalyzer = new SEOAnalyzer();
        $this->geoAnalyzer = new GEOAnalyzer();
        $this->securityAnalyzer = new SecurityAnalyzer();
        $this->accessibilityAnalyzer = new AccessibilityAnalyzer();
        $this->bestPracticeAnalyzer = new BestPracticeAnalyzer();
        $this->scoreCalculator = new ScoreCalculator();
    }

    /**
     * Run a scan on a target URL.
     */
    public function scan(string $targetUrl): array
    {
        $baseUrl = ParallelFetcher::extractBaseUrl($targetUrl);

        // Fetch
        $fetchResults = $this->fetcher->fetchAll($baseUrl, $targetUrl);
        $mainResult = $fetchResults['main'];

        // Parse main page
        $parsed = $this->parser->parse($mainResult['html'], $targetUrl);

        // Run category analyses
        $discovery = $this->discoveryAnalyzer->analyze($fetchResults);
        $robotsAnalysis = $discovery['robots'];
        $sitemapAnalysis = $discovery['sitemap'];
        $llmsAnalysis = $discovery['llms'];

        $aiBotStatus = $this->discoveryAnalyzer->analyze($fetchResults)['robots'];
        // Wait, checkAIBots is on RobotsAnalyzer, so let's call it via RobotsAnalyzer directly:
        $robotsAnalyzer = new \OptimAI\Discovery\RobotsAnalyzer();
        $aiBotsStatus = $robotsAnalyzer->checkAIBots($robotsAnalysis['content'] ?? '');

        // Generate checks
        $seoChecks = $this->seoAnalyzer->analyze($parsed, $mainResult, $robotsAnalysis, $sitemapAnalysis);
        $geoChecks = $this->geoAnalyzer->analyze($parsed, $fetchResults, $aiBotsStatus);
        $securityChecks = $this->securityAnalyzer->analyze($mainResult['headers']);
        $accessibilityChecks = $this->accessibilityAnalyzer->analyze($parsed);
        $bestPracticeChecks = $this->bestPracticeAnalyzer->analyze($parsed, $mainResult, $mainResult['headers']);

        // Calculate scores
        $scores = $this->scoreCalculator->calculate(
            $seoChecks,
            $geoChecks,
            $securityChecks,
            $accessibilityChecks,
            $bestPracticeChecks
        );

        // Detect CMS
        $cms = Validator::detectCMS($mainResult['html'], $mainResult['headers']);

        // Build response matching structure expected by public/ajax/run-audit.php
        return [
            'url' => $targetUrl,
            'final_url' => $mainResult['final_url'],
            'cms' => $cms,
            'response_time_ms' => $mainResult['response_time_ms'],
            'page_size_kb' => round($mainResult['size_bytes'] / 1024, 2),
            'scores' => $scores,
            'checks' => [
                'seo' => $seoChecks,
                'geo' => $geoChecks,
                'security' => $securityChecks,
                'accessibility' => $accessibilityChecks,
                'best_practices' => $bestPracticeChecks,
            ],
            'page_summary' => [
                'title' => $parsed['title'],
                'description' => $parsed['description'],
                'word_count' => $parsed['word_count'],
                'image_count' => $parsed['image_count'],
                'schema_types' => $parsed['schema_types'],
                'has_llms_txt' => $llmsAnalysis['llms_txt']['exists'],
                'has_llms_full_txt' => $llmsAnalysis['llms_full_txt']['exists'],
            ],
            'robots_analysis' => [
                'exists' => $robotsAnalysis['exists'],
                'ai_bots' => $aiBotsStatus,
            ],
            'sitemap_analysis' => [
                'exists' => $sitemapAnalysis['exists'],
                'total_urls' => $sitemapAnalysis['total_urls'],
            ],
        ];
    }
}
