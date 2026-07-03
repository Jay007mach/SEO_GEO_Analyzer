<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * CrawlResult — Aggregated output from a complete website crawl.
 *
 * Contains crawl statistics, discovery file results, and a reference to the 
 * unique job ID. Full page data is persisted to the database to prevent 
 * memory exhaustion on large sites. Consumed by WebsiteContextBuilder to 
 * produce the WebsiteContext.
 */
class CrawlResult
{
    /** @var string Unique ID linking to crawl_jobs and crawl_pages tables */
    public string $crawlJobId = '';

    /** @var array<string, array{status: int, depth: int, canonical: ?string}> Lightweight page summaries */
    public array $pages = [];

    /** The homepage PageResponse (kept in memory for quick access by analyzers) */
    public ?PageResponse $homepageResponse = null;

    /** The homepage parsed data */
    public array $homepageParsed = [];

    /** Discovery file responses */
    public ?PageResponse $robotsResponse = null;
    public ?PageResponse $sitemapResponse = null;
    public ?PageResponse $llmsResponse = null;
    public ?PageResponse $llmsFullResponse = null;

    /** Crawl statistics */
    public int $pagesCrawled = 0;
    public int $pagesErrored = 0;
    public float $totalTimeSeconds = 0.0;
    public int $maxDepthReached = 0;
    public string $stopReason = ''; // 'complete', 'page_limit', 'depth_limit', 'time_limit', 'error'
    public array $errors = []; // URL => error message

    /** The base URL and target URL */
    public string $baseUrl = '';
    public string $targetUrl = '';

    /**
     * Add a lightweight summary of a crawled page to the result set.
     */
    public function addPageSummary(string $url, int $statusCode, int $depth, ?string $canonical = null): void
    {
        $this->pages[$url] = [
            'status'    => $statusCode,
            'depth'     => $depth,
            'canonical' => $canonical,
        ];
        $this->pagesCrawled++;
        if ($depth > $this->maxDepthReached) {
            $this->maxDepthReached = $depth;
        }
    }

    /**
     * Record an error for a URL.
     */
    public function addError(string $url, string $error): void
    {
        $this->errors[$url] = $error;
        $this->pagesErrored++;
    }

    /**
     * Get all page URLs that were successfully crawled.
     */
    public function getCrawledUrls(): array
    {
        return array_keys($this->pages);
    }
}
