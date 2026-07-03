<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Context;

use OptimAI\Core\URLNormalizer;

/**
 * WebsiteContextBuilder (FileGeneration)
 *
 * Builds the FileGeneration\Context\WebsiteContext from raw audit JSON.
 * Refactored to use URLNormalizer for URL cleaning and to simplify
 * internal link verification (no longer duplicates crawl engine work).
 */
class WebsiteContextBuilder
{
    /**
     * Build a WebsiteContext from the raw audit JSON array.
     */
    public function build(array $rawAudit): WebsiteContext
    {
        $context = new WebsiteContext();

        $context->url = $rawAudit['url'] ?? '';
        $context->finalUrl = $rawAudit['final_url'] ?? $context->url;
        $context->cms = $rawAudit['cms'] ?? null;

        if (!empty($context->url)) {
            $context->domain = URLNormalizer::extractDomain($context->url);
        }

        $summary = $rawAudit['page_summary'] ?? [];
        $context->title = $summary['title'] ?? '';
        $context->metaDescription = $summary['description'] ?? '';
        $context->schemaTypes = $summary['schema_types'] ?? [];
        $context->jsonLd = $summary['json_ld'] ?? [];
        $context->images = $summary['images'] ?? [];
        $context->internalLinks = $summary['internal_links'] ?? [];

        $robots = $rawAudit['robots_analysis'] ?? [];
        $context->existingRobotsTxt = $robots['content'] ?? '';

        $sitemap = $rawAudit['sitemap_analysis'] ?? [];
        $context->detectedSitemaps = $sitemap['sitemaps'] ?? [];
        
        $context->hasProductSchema = in_array('Product', $context->schemaTypes);
        
        $crawlStats = $rawAudit['crawl_stats'] ?? [];
        $context->crawlStats = $crawlStats;
        $context->crawlJobId = $crawlStats['job_id'] ?? '';
        
        // Fetch page details from database if available
        if (!empty($context->crawlJobId)) {
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT url, depth, parsed_json, status_code FROM crawl_pages WHERE crawl_job_id = ?");
                $stmt->execute([$context->crawlJobId]);
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $url = $row['url'];
                    $context->pageDepths[$url] = (int)$row['depth'];
                    $parsed = json_decode($row['parsed_json'], true) ?: [];
                    $context->pageDetails[$url] = [
                        'status_code' => (int)$row['status_code'],
                        'canonical'   => $parsed['canonical'] ?? null,
                        'noindex'     => $parsed['noindex'] ?? false,
                    ];
                }
            } catch (\Exception $e) {
                // Silently fallback if DB is unavailable
            }
        }

        // Scan internal links for potential paths (Admin, Login, APIs)
        $this->detectSpecialPaths($context);

        // Normalize and deduplicate internal links
        $this->normalizeInternalLinks($context);

        // Extract organization and product details from JSON-LD
        $this->extractSchemaDetails($context);

        return $context;
    }

    private function detectSpecialPaths(WebsiteContext $context): void
    {
        foreach ($context->internalLinks as $link) {
            $path = strtolower(parse_url($link, PHP_URL_PATH) ?? '');
            if (empty($path)) continue;

            if (preg_match('#^/(admin|wp-admin|dashboard|backend)(/|$)#', $path)) {
                $context->detectedAdminPaths[] = $path;
            }
            if (preg_match('#^/(login|signin|auth)(/|$)#', $path)) {
                $context->detectedLoginPaths[] = $path;
            }
            if (preg_match('#^/(api|v1|v2|graphql)(/|$)#', $path)) {
                $context->detectedApis[] = $path;
            }
        }

        $context->detectedAdminPaths = array_values(array_unique($context->detectedAdminPaths));
        $context->detectedLoginPaths = array_values(array_unique($context->detectedLoginPaths));
        $context->detectedApis = array_values(array_unique($context->detectedApis));
    }

    private function extractSchemaDetails(WebsiteContext $context): void
    {
        foreach ($context->jsonLd as $schema) {
            $type = $schema['@type'] ?? '';

            if (is_array($type)) {
                $type = $type[0] ?? ''; // handle multiple types
            }

            if ($type === 'Organization' || $type === 'OnlineStore' || $type === 'Corporation' || $type === 'LocalBusiness') {
                $context->organization = [
                    'name' => $schema['name'] ?? $context->title,
                    'url' => $schema['url'] ?? $context->url,
                    'logo' => $schema['logo'] ?? '',
                    'description' => $schema['description'] ?? '',
                    'contactPoint' => $schema['contactPoint'] ?? [],
                    'address' => $schema['address'] ?? [],
                    'sameAs' => $schema['sameAs'] ?? [],
                    'email' => $schema['email'] ?? '',
                    'telephone' => $schema['telephone'] ?? '',
                    'foundingDate' => $schema['foundingDate'] ?? '',
                    'areaServed' => $schema['areaServed'] ?? [],
                    'serviceArea' => $schema['serviceArea'] ?? [],
                    'knowsAbout' => $schema['knowsAbout'] ?? [],
                    'brand' => $schema['brand'] ?? [],
                    'parentOrganization' => $schema['parentOrganization'] ?? [],
                ];
            }

            if (($type === 'Product' || (is_array($schema['@type'] ?? null) && in_array('Product', $schema['@type'], true)))) {
                $context->products[] = $schema;
            }
        }

        // Fallback organization logic if missing
        if (empty($context->organization)) {
            $context->organization = [
                'name' => $context->title ?: $context->domain,
                'url' => $context->url,
            ];
            // Attempt to find logo in images
            foreach ($context->images as $img) {
                if (stripos($img['src'] ?? '', 'logo') !== false || stripos($img['alt'] ?? '', 'logo') !== false) {
                    $context->organization['logo'] = $img['src'];
                    break;
                }
            }
        }
    }

    /**
     * Normalize and deduplicate internal links using URLNormalizer.
     * Replaces the old verifyInternalLinks() that made live HTTP requests.
     * The crawl engine now handles link verification during the crawl.
     */
    private function normalizeInternalLinks(WebsiteContext $context): void
    {
        $normalized = [];

        foreach ($context->internalLinks as $link) {
            $clean = URLNormalizer::normalize($link);

            // Verify it's internal
            if (!URLNormalizer::isInternal($clean, $context->domain)) {
                continue;
            }

            $normalized[] = $clean;
        }

        $context->internalLinks = array_values(array_unique($normalized));
        sort($context->internalLinks);
    }
}
