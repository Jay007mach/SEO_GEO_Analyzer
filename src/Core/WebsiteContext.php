<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * WebsiteContext — Aggregated website data built from a multi-page crawl.
 *
 * Instead of providing single-page parsed data to analyzers, this DTO
 * contains site-wide aggregated information. Every analyzer consumes
 * this context to produce more accurate, multi-page-aware results.
 *
 * The homepage-specific data is preserved for backward compatibility
 * and for checks that are inherently homepage-centric.
 */
class WebsiteContext
{
    // ── Identity ──
    public string $crawlJobId = '';
    public string $targetUrl = '';
    public string $baseUrl = '';
    public string $finalUrl = '';
    public string $domain = '';
    public string $cms = 'Unknown';

    // ── Homepage data (preserved for backward compatibility) ──
    public array $homepageParsed = [];
    public array $homepageHeaders = [];
    public int $homepageResponseTimeMs = 0;
    public int $homepageSizeBytes = 0;
    public string $homepageHtml = '';
    public string $homepageFinalUrl = '';

    // ── Crawl statistics ──
    public int $pagesCrawled = 0;
    public int $pagesErrored = 0;
    public float $crawlTimeSeconds = 0.0;
    public int $maxDepthReached = 0;
    public string $crawlStopReason = '';

    // ── Aggregated page data ──
    /** @var array<string, array> URL => parsed data for each crawled page */
    public array $pageData = [];

    /** @var array<string, int> URL => depth for each crawled page */
    public array $pageDepths = [];

    // ── Multi-page SEO aggregations ──
    /** @var array<string, string[]> title => [url, url, ...] */
    public array $titlesByPage = [];

    /** @var array<string, string[]> description => [url, url, ...] */
    public array $descriptionsByPage = [];

    /** @var array<string, string[]> canonical => [url, url, ...] */
    public array $canonicalsByPage = [];

    /** @var array<string, bool> URL => has H1 */
    public array $h1CoverageByPage = [];

    /** @var string[] Titles that appear on multiple pages */
    public array $duplicateTitles = [];

    /** @var string[] Descriptions that appear on multiple pages */
    public array $duplicateDescriptions = [];

    /** @var string[] URLs with missing titles */
    public array $pagesWithoutTitle = [];

    /** @var string[] URLs with missing descriptions */
    public array $pagesWithoutDescription = [];

    /** @var string[] URLs with missing H1 */
    public array $pagesWithoutH1 = [];

    /** @var string[] URLs with missing canonical */
    public array $pagesWithoutCanonical = [];

    // ── Aggregated link graph ──
    /** @var array<string, string[]> source URL => [target URLs] */
    public array $internalLinkGraph = [];

    /** @var string[] All unique internal links found across pages */
    public array $allInternalLinks = [];

    /** @var string[] All unique external links found across pages */
    public array $allExternalLinks = [];

    /** @var string[] Pages that are never linked to from any crawled page */
    public array $orphanPages = [];

    // ── Aggregated schema data ──
    /** @var string[] All schema types found across all pages */
    public array $allSchemaTypes = [];

    /** @var array All JSON-LD blocks found across all pages */
    public array $allJsonLd = [];

    public bool $hasOrgSchema = false;
    public bool $hasFaqSchema = false;
    public bool $hasProductSchema = false;
    public bool $hasBreadcrumbSchema = false;
    public bool $hasAuthor = false;

    // ── Aggregated image data ──
    public int $totalImages = 0;
    public int $totalImagesWithAlt = 0;
    public int $totalWebpImages = 0;

    // ── Aggregated content stats ──
    public int $totalWordCount = 0;
    public float $avgWordCount = 0.0;

    // ── Aggregated accessibility data ──
    public int $totalFormInputs = 0;
    public int $totalUnlabeledInputs = 0;
    public int $totalButtonsNoText = 0;

    // ── Aggregated heading data ──
    public array $allHeadings = []; // [{url, level, text}]

    // ── Discovery files ──
    public array $robotsAnalysis = [];
    public array $sitemapAnalysis = [];
    public array $llmsAnalysis = [];
    public string $robotsContent = '';
    public array $aiBotStatus = [];

    // ── OpenGraph / Twitter (homepage) ──
    public string $ogTitle = '';
    public string $ogDescription = '';
    public string $ogImage = '';
    public string $twitterCard = '';
    public string $twitterTitle = '';

    // ── Discovery file fetch responses (for backward compat) ──
    public array $fetchResults = [];

    // ── Errors from crawl ──
    public array $crawlErrors = [];
}
