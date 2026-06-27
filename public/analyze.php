<?php
/*
--------------------------------------------------
analyze.php — JSON API Endpoint

POST /analyze.php
Content-Type: application/json
Body: {"url": "https://example.com"}

Returns full SEO + GEO audit report as JSON.
--------------------------------------------------
*/

error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Classes/Downloader.php';
require_once __DIR__ . '/../src/Classes/Parser.php';
require_once __DIR__ . '/../src/Classes/URLManager.php';
require_once __DIR__ . '/../src/Classes/Crawler.php';
require_once __DIR__ . '/../src/Analyzers/ParallelFetcher.php';
require_once __DIR__ . '/../src/Analyzers/RobotsAnalyzer.php';
require_once __DIR__ . '/../src/Analyzers/SitemapAnalyzer.php';
require_once __DIR__ . '/../src/Analyzers/SEOAnalyzer.php';
require_once __DIR__ . '/../src/Analyzers/GEOAnalyzer.php';
require_once __DIR__ . '/../src/Analyzers/SecurityAnalyzer.php';
require_once __DIR__ . '/../src/Analyzers/AccessibilityAnalyzer.php';
require_once __DIR__ . '/../src/Analyzers/BestPracticeAnalyzer.php';
require_once __DIR__ . '/../src/Analyzers/ScoreCalculator.php';

try {

    // Only accept POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['error' => 'Only POST method is accepted']);
        exit;
    }

    // Read JSON body
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input || !isset($input['url']) || empty($input['url'])) {
        echo json_encode(['error' => 'Please provide a valid URL']);
        exit;
    }

    $url = trim($input['url']);

    // Ensure URL has protocol
    if (!preg_match('/^https?:\/\//i', $url)) {
        $url = 'https://' . $url;
    }

    // Validate URL format
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        echo json_encode(['error' => 'Invalid URL format']);
        exit;
    }

    // ===================================
    // SSRF Protection
    // ===================================
    $parsed = parse_url($url);

    // Only allow http and https schemes
    $scheme = strtolower($parsed['scheme'] ?? '');
    if (!in_array($scheme, ['http', 'https'], true)) {
        echo json_encode(['error' => 'Only http:// and https:// URLs are allowed']);
        exit;
    }

    $host = strtolower($parsed['host'] ?? '');

    // Block localhost and loopback
    if (in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true)) {
        echo json_encode(['error' => 'Private/internal URLs are not allowed']);
        exit;
    }

    // Block AWS metadata endpoint
    if (preg_match('/^169\.254\./', $host)) {
        echo json_encode(['error' => 'Private/internal URLs are not allowed']);
        exit;
    }

    // Block RFC-1918 private IP ranges
    if (
        preg_match('/^10\./', $host) ||
        preg_match('/^172\.(1[6-9]|2\d|3[01])\./', $host) ||
        preg_match('/^192\.168\./', $host)
    ) {
        echo json_encode(['error' => 'Private/internal URLs are not allowed']);
        exit;
    }

    // ===================================
    // 1. Extract base URL
    // ===================================
    $baseUrl = ParallelFetcher::extractBaseUrl($url);

    // ===================================
    // 2. Parallel fetch (5 URLs)
    // ===================================
    $fetcher = new ParallelFetcher();
    $fetchResults = $fetcher->fetchAll($baseUrl, $url);

    $mainResult = $fetchResults['main'];

    // Check if main page is reachable
    if ($mainResult['status'] === 0 || empty($mainResult['html'])) {
        echo json_encode([
            'error' => 'Cannot reach URL. Status: ' . $mainResult['status'] .
                       ($mainResult['error'] ? ' — ' . $mainResult['error'] : '')
        ]);
        exit;
    }

    // ===================================
    // 3. Parse HTML
    // ===================================
    $html = substr($mainResult['html'], 0, MAX_HTML_BYTES);

    $parser = new Parser();
    $parsed = $parser->parse($html, $url);

    // ===================================
    // 4. Robots Analysis
    // ===================================
    $robotsAnalyzer = new RobotsAnalyzer();
    $robotsResult = $robotsAnalyzer->analyze($fetchResults['robots']);

    $aiBotStatus = [];
    if ($robotsResult['exists'] && !empty($robotsResult['content'])) {
        $aiBotStatus = $robotsAnalyzer->checkAIBots($robotsResult['content']);
    } else {
        // No robots.txt — all bots are allowed
        $bots = ['GPTBot','ClaudeBot','anthropic-ai','PerplexityBot','Google-Extended',
                 'CCBot','Bytespider','Applebot-Extended','FacebookBot','Diffbot','YouBot','cohere-ai'];
        foreach ($bots as $bot) {
            $aiBotStatus[$bot] = ['allowed' => true, 'rule' => 'no robots.txt'];
        }
    }

    // ===================================
    // 5. Sitemap Analysis
    // ===================================
    $sitemapAnalyzer = new SitemapAnalyzer();
    $sitemapResult = $sitemapAnalyzer->analyze($fetchResults['sitemap']);

    // ===================================
    // 6. Run all 5 category analyzers
    // ===================================
    $seoAnalyzer = new SEOAnalyzer();
    $seoChecks = $seoAnalyzer->analyze($parsed, $mainResult, $robotsResult, $sitemapResult);

    $geoAnalyzer = new GEOAnalyzer();
    $geoChecks = $geoAnalyzer->analyze($parsed, $fetchResults, $aiBotStatus);

    $securityAnalyzer = new SecurityAnalyzer();
    $securityChecks = $securityAnalyzer->analyze($mainResult['headers']);

    $accessibilityAnalyzer = new AccessibilityAnalyzer();
    $accessibilityChecks = $accessibilityAnalyzer->analyze($parsed);

    $bestPracticeAnalyzer = new BestPracticeAnalyzer();
    $bestPracticeChecks = $bestPracticeAnalyzer->analyze($parsed, $mainResult, $mainResult['headers']);

    // ===================================
    // 7. Calculate scores
    // ===================================
    $scoreCalc = new ScoreCalculator();
    $scores = $scoreCalc->calculate(
        $seoChecks,
        $geoChecks,
        $securityChecks,
        $accessibilityChecks,
        $bestPracticeChecks
    );

    // ===================================
    // 8. Detect CMS
    // ===================================
    $cms = ScoreCalculator::detectCMS($mainResult['html'], $mainResult['headers']);

    // ===================================
    // 9. Broken link sampling
    // ===================================
    $brokenLinks = [];
    try {
        $crawler = new Crawler();
        $crawlResults = $crawler->crawl($url, MAX_SAMPLE_LINKS);
        foreach ($crawlResults as $cr) {
            $brokenLinks[] = [
                'url'    => $cr['url'],
                'status' => $cr['status'],
                'broken' => $cr['broken'],
            ];
        }
    } catch (Exception $e) {
        // Silently skip broken link sampling on error
    }

    // ===================================
    // 10. Build response
    // ===================================
    $response = [
        'url'             => $url,
        'final_url'       => $mainResult['final_url'],
        'cms'             => $cms,
        'response_time_ms'=> $mainResult['response_time_ms'],
        'page_size_kb'    => round($mainResult['size_bytes'] / 1024, 1),
        'analyzed_at'     => date('Y-m-d H:i:s'),

        'scores' => $scores,

        'checks' => [
            'seo'            => $seoChecks,
            'geo'            => $geoChecks,
            'security'       => $securityChecks,
            'accessibility'  => $accessibilityChecks,
            'best_practices' => $bestPracticeChecks,
        ],

        'page_summary' => [
            'title'              => $parsed['title'],
            'description'        => $parsed['description'],
            'word_count'         => $parsed['word_count'],
            'image_count'        => $parsed['image_count'],
            'webp_count'         => $parsed['webp_count'],
            'internal_link_count'=> count($parsed['internal_links']),
            'schema_types'       => $parsed['schema_types'],
            'has_robots_txt'     => $robotsResult['exists'],
            'has_sitemap_xml'    => $sitemapResult['exists'],
            'has_llms_txt'       => ($fetchResults['llms']['status'] == 200),
            'has_llms_full_txt'  => ($fetchResults['llms_full']['status'] == 200),
            'sitemap_url_count'  => $sitemapResult['total_urls'],
        ],

        'robots_analysis' => [
            'accessible'   => $robotsResult['exists'],
            'sitemap_urls' => $robotsResult['sitemaps'],
            'ai_bots'      => $aiBotStatus,
        ],

        'broken_links' => $brokenLinks,

        'error' => null,
    ];

    echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {

    echo json_encode([
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
    ]);

}
