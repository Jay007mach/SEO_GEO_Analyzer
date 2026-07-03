<?php
declare(strict_types=1);

namespace OptimAI\Core;

use OptimAI\Discovery\DiscoveryAnalyzer;
use OptimAI\Discovery\RobotsAnalyzer;
use PDO;

/**
 * WebsiteContextBuilder — Builds a WebsiteContext from a CrawlResult.
 *
 * Aggregates parsed data from all crawled pages into a unified context:
 * duplicate titles, duplicate descriptions, duplicate canonicals,
 * internal link graph, orphan pages, schema coverage, image stats, etc.
 *
 * This is the bridge between the crawl engine and the analyzer layer.
 */
class WebsiteContextBuilder
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Build a WebsiteContext from a completed CrawlResult.
     */
    public function build(CrawlResult $crawlResult): WebsiteContext
    {
        $ctx = new WebsiteContext();

        // ── Identity ──
        $ctx->crawlJobId = $crawlResult->crawlJobId;
        $ctx->targetUrl = $crawlResult->targetUrl;
        $ctx->baseUrl   = $crawlResult->baseUrl;
        $ctx->domain    = URLNormalizer::extractDomain($crawlResult->targetUrl);

        // ── Crawl stats ──
        $ctx->pagesCrawled    = $crawlResult->pagesCrawled;
        $ctx->pagesErrored    = $crawlResult->pagesErrored;
        $ctx->crawlTimeSeconds = $crawlResult->totalTimeSeconds;
        $ctx->maxDepthReached = $crawlResult->maxDepthReached;
        $ctx->crawlStopReason = $crawlResult->stopReason;
        $ctx->crawlErrors     = $crawlResult->errors;

        // ── Homepage data ──
        if ($crawlResult->homepageResponse !== null) {
            $ctx->homepageFinalUrl      = $crawlResult->homepageResponse->finalUrl;
            $ctx->finalUrl              = $crawlResult->homepageResponse->finalUrl;
            $ctx->homepageHeaders       = $crawlResult->homepageResponse->headers;
            $ctx->homepageResponseTimeMs = $crawlResult->homepageResponse->responseTimeMs;
            $ctx->homepageSizeBytes     = $crawlResult->homepageResponse->sizeBytes;
            $ctx->homepageHtml          = $crawlResult->homepageResponse->html;
        }
        $ctx->homepageParsed = $crawlResult->homepageParsed;

        // ── OpenGraph / Twitter from homepage ──
        $ctx->ogTitle        = $ctx->homepageParsed['og_title'] ?? '';
        $ctx->ogDescription  = $ctx->homepageParsed['og_description'] ?? '';
        $ctx->ogImage        = $ctx->homepageParsed['og_image'] ?? '';
        $ctx->twitterCard    = $ctx->homepageParsed['twitter_card'] ?? '';
        $ctx->twitterTitle   = $ctx->homepageParsed['twitter_title'] ?? '';

        // ── Build discovery fetch results for backward compatibility ──
        $ctx->fetchResults = $this->buildFetchResults($crawlResult);

        // ── Discovery analysis ──
        $this->buildDiscoveryData($ctx, $crawlResult);

        // ── Fetch Page Data from DB ──
        // Instead of relying on in-memory CrawlResult->pages, we pull from DB.
        $stmt = $this->db->prepare("SELECT url, depth, parsed_json FROM crawl_pages WHERE crawl_job_id = ?");
        $stmt->execute([$crawlResult->crawlJobId]);

        $allSchemaTypes = [];
        $allJsonLd      = [];
        $totalImages    = 0;
        $imagesWithAlt  = 0;
        $webpCount      = 0;
        $totalWords     = 0;
        $totalInputs    = 0;
        $unlabeled      = 0;
        $buttonsNoText  = 0;

        $allInternalLinks = [];
        $allExternalLinks = [];
        $linkedTo = []; // URLs that are linked to from at least one page
        $allCrawledUrls = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $url    = $row['url'];
            $depth  = (int)$row['depth'];
            $parsed = json_decode($row['parsed_json'], true) ?: [];

            $allCrawledUrls[] = $url;

            $ctx->pageData[$url]   = $parsed;
            $ctx->pageDepths[$url] = $depth;

            // Titles
            $title = trim($parsed['title'] ?? '');
            if (!empty($title)) {
                $ctx->titlesByPage[$title][] = $url;
            } else {
                $ctx->pagesWithoutTitle[] = $url;
            }

            // Descriptions
            $desc = trim($parsed['description'] ?? '');
            if (!empty($desc)) {
                $ctx->descriptionsByPage[$desc][] = $url;
            } else {
                $ctx->pagesWithoutDescription[] = $url;
            }

            // Canonicals
            $canonical = $parsed['canonical'] ?? null;
            if (!empty($canonical)) {
                $ctx->canonicalsByPage[$canonical][] = $url;
            } else {
                $ctx->pagesWithoutCanonical[] = $url;
            }

            // H1 coverage
            $hasH1 = !empty($parsed['h1_tags']);
            $ctx->h1CoverageByPage[$url] = $hasH1;
            if (!$hasH1) {
                $ctx->pagesWithoutH1[] = $url;
            }

            // Schema
            foreach ($parsed['schema_types'] ?? [] as $type) {
                $allSchemaTypes[] = $type;
            }
            foreach ($parsed['json_ld'] ?? [] as $ld) {
                $allJsonLd[] = $ld;
            }

            // Images
            $totalImages   += $parsed['image_count'] ?? 0;
            $imagesWithAlt += $parsed['images_with_alt'] ?? 0;
            $webpCount     += $parsed['webp_count'] ?? 0;

            // Word count
            $totalWords += $parsed['word_count'] ?? 0;

            // Accessibility
            foreach ($parsed['form_inputs'] ?? [] as $input) {
                $totalInputs++;
                if (!$input['has_label'] && !$input['has_aria']) {
                    $unlabeled++;
                }
            }
            $buttonsNoText += $parsed['buttons_no_text'] ?? 0;

            // Headings
            foreach ($parsed['heading_order'] ?? [] as $heading) {
                $ctx->allHeadings[] = array_merge($heading, ['url' => $url]);
            }

            // ── Link Graph ──
            $internalLinks = $parsed['internal_links'] ?? [];
            $externalLinks = $parsed['external_links'] ?? [];

            $ctx->internalLinkGraph[$url] = $internalLinks;

            foreach ($internalLinks as $link) {
                $normalized = URLNormalizer::normalize($link);
                $allInternalLinks[] = $normalized;
                $linkedTo[$normalized] = true;
            }

            foreach ($externalLinks as $link) {
                $allExternalLinks[] = $link;
            }
        }

        // ── Finalize Aggregates ──
        $ctx->allSchemaTypes = array_values(array_unique($allSchemaTypes));
        $ctx->allJsonLd      = $allJsonLd;
        $ctx->hasOrgSchema   = in_array('Organization', $ctx->allSchemaTypes);
        $ctx->hasFaqSchema   = in_array('FAQPage', $ctx->allSchemaTypes);
        $ctx->hasProductSchema    = in_array('Product', $ctx->allSchemaTypes);
        $ctx->hasBreadcrumbSchema = in_array('BreadcrumbList', $ctx->allSchemaTypes);
        $ctx->hasAuthor      = in_array('Person', $ctx->allSchemaTypes) || ($ctx->homepageParsed['has_author'] ?? false);

        $ctx->totalImages        = $totalImages;
        $ctx->totalImagesWithAlt = $imagesWithAlt;
        $ctx->totalWebpImages    = $webpCount;

        $ctx->totalWordCount = $totalWords;
        $ctx->avgWordCount   = $ctx->pagesCrawled > 0 ? round($totalWords / $ctx->pagesCrawled, 1) : 0.0;

        $ctx->totalFormInputs     = $totalInputs;
        $ctx->totalUnlabeledInputs = $unlabeled;
        $ctx->totalButtonsNoText  = $buttonsNoText;

        $ctx->allInternalLinks = array_values(array_unique($allInternalLinks));
        $ctx->allExternalLinks = array_values(array_unique($allExternalLinks));

        // ── Detect duplicates ──
        $this->detectDuplicates($ctx);

        // ── Orphan pages ──
        $homepageNorm = URLNormalizer::normalize($ctx->finalUrl ?: $ctx->targetUrl);
        foreach ($allCrawledUrls as $pageUrl) {
            $pageNorm = URLNormalizer::normalize($pageUrl);
            if ($pageNorm === $homepageNorm) {
                continue; // homepage is not an orphan
            }
            if (!isset($linkedTo[$pageNorm])) {
                $ctx->orphanPages[] = $pageUrl;
            }
        }

        // ── CMS detection from homepage ──
        $ctx->cms = \OptimAI\Helpers\Validator::detectCMS(
            $ctx->homepageHtml,
            $ctx->homepageHeaders
        );

        return $ctx;
    }

    /**
     * Build legacy fetchResults array for backward compatibility with DiscoveryAnalyzer.
     */
    private function buildFetchResults(CrawlResult $crawlResult): array
    {
        return [
            'main'      => $crawlResult->homepageResponse ? $crawlResult->homepageResponse->toArray() : $this->emptyFetchResult(''),
            'robots'    => $crawlResult->robotsResponse ? $crawlResult->robotsResponse->toArray() : $this->emptyFetchResult($crawlResult->baseUrl . '/robots.txt'),
            'sitemap'   => $crawlResult->sitemapResponse ? $crawlResult->sitemapResponse->toArray() : $this->emptyFetchResult($crawlResult->baseUrl . '/sitemap.xml'),
            'llms'      => $crawlResult->llmsResponse ? $crawlResult->llmsResponse->toArray() : $this->emptyFetchResult($crawlResult->baseUrl . '/llms.txt'),
            'llms_full' => $crawlResult->llmsFullResponse ? $crawlResult->llmsFullResponse->toArray() : $this->emptyFetchResult($crawlResult->baseUrl . '/llms-full.txt'),
        ];
    }

    private function emptyFetchResult(string $url): array
    {
        return [
            'status' => 0, 'html' => '', 'headers' => [], 'raw_headers' => '',
            'error' => '', 'url' => $url, 'final_url' => $url,
            'response_time_ms' => 0, 'size_bytes' => 0,
        ];
    }

    /**
     * Run discovery analyzers and populate context.
     */
    private function buildDiscoveryData(WebsiteContext $ctx, CrawlResult $crawlResult): void
    {
        $discoveryAnalyzer = new DiscoveryAnalyzer();
        $discovery = $discoveryAnalyzer->analyze($ctx->fetchResults);

        $ctx->robotsAnalysis  = $discovery['robots'];
        $ctx->sitemapAnalysis = $discovery['sitemap'];
        $ctx->llmsAnalysis    = $discovery['llms'];
        $ctx->robotsContent   = $ctx->robotsAnalysis['content'] ?? '';

        // AI bot status
        $robotsAnalyzer = new RobotsAnalyzer();
        $ctx->aiBotStatus = $robotsAnalyzer->checkAIBots($ctx->robotsContent);
    }

    /**
     * Detect duplicate titles and descriptions across pages.
     */
    private function detectDuplicates(WebsiteContext $ctx): void
    {
        foreach ($ctx->titlesByPage as $title => $urls) {
            if (count($urls) > 1) {
                $ctx->duplicateTitles[] = $title;
            }
        }

        foreach ($ctx->descriptionsByPage as $desc => $urls) {
            if (count($urls) > 1) {
                $ctx->duplicateDescriptions[] = $desc;
            }
        }
    }
}
