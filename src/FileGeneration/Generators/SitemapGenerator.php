<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Generators;

use OptimAI\FileGeneration\Contracts\GeneratorInterface;
use OptimAI\FileGeneration\Context\WebsiteContext;
use OptimAI\FileGeneration\Validators\ValidationResult;
use OptimAI\FileGeneration\Validators\SitemapValidator;
use OptimAI\FileGeneration\Helpers\GeneratorHelper;

class SitemapGenerator implements GeneratorInterface
{
    private const MAX_URLS_PER_SITEMAP = 50000;

    /**
     * Populated only when the URL set exceeds MAX_URLS_PER_SITEMAP.
     * Holds [filename => xml] for each chunk beyond the first, so a
     * caller (e.g. FileGenerationEngine) can persist them alongside
     * the primary sitemap index returned by generate().
     *
     * @var array<string,string>
     */
    private array $additionalChunks = [];

    public function getAdditionalChunks(): array
    {
        return $this->additionalChunks;
    }

    public function generate(WebsiteContext $context): string
    {
        $urls = [];
        $homepage = rtrim($context->finalUrl, '/');
        
        // Ensure homepage is prioritized if it exists
        if (isset($context->pageDetails[$homepage])) {
            $urls[$homepage] = $homepage;
        } elseif (isset($context->pageDetails[$context->url])) {
            $urls[$context->url] = $context->url;
        }

        // Iterate through VERIFIED pages from the crawl
        foreach ($context->pageDetails as $url => $details) {
            
            // 1. Must be HTTP 200
            if ($details['status_code'] !== 200) {
                continue;
            }
            
            // 2. Must not be noindex
            if ($details['noindex'] === true) {
                continue;
            }
            
            // 3. Exclude Parameter URLs (unless it's the absolute homepage)
            if (str_contains($url, '?') && $url !== $homepage && $url !== $context->url) {
                continue;
            }
            
            // 4. Must be Canonical
            if (!empty($details['canonical'])) {
                // Remove trailing slashes for comparison
                $canonical = rtrim($details['canonical'], '/');
                $current = rtrim($url, '/');
                
                // If it declares a canonical that is NOT itself, skip it
                if ($canonical !== $current) {
                    continue;
                }
            }
            
            // 5. Exclude Admin / Login pages
            $path = parse_url($url, PHP_URL_PATH) ?? '';
            $isRestricted = false;
            foreach ($context->detectedAdminPaths as $adminPath) {
                if (str_starts_with($path, rtrim($adminPath, '/'))) {
                    $isRestricted = true; break;
                }
            }
            foreach ($context->detectedLoginPaths as $loginPath) {
                if (str_starts_with($path, rtrim($loginPath, '/'))) {
                    $isRestricted = true; break;
                }
            }
            
            if ($isRestricted) {
                continue;
            }
            
            // Remove duplicate slashes
            $cleanUrl = preg_replace('#(?<!:)//+#', '/', $url);
            $urls[$cleanUrl] = $cleanUrl;
        }
        
        // Remove duplicate canonicals (already handled by keying by cleanUrl, but just to be sure)
        $urls = array_values($urls);
        
        // Ensure homepage is always first
        $finalUrls = [];
        if (($key = array_search($homepage, $urls)) !== false) {
            unset($urls[$key]);
            $finalUrls[] = $homepage;
        }
        sort($urls);
        $finalUrls = array_merge($finalUrls, $urls);
        
        $this->additionalChunks = [];

        // Standards compliance: a single sitemap file may hold at most
        // 50,000 URLs. Beyond that we split into chunks and return a
        // <sitemapindex> from generate(), exposing the extra chunks via
        // getAdditionalChunks() for the caller to persist.
        if (count($finalUrls) > self::MAX_URLS_PER_SITEMAP) {
            $chunks = array_chunk($finalUrls, self::MAX_URLS_PER_SITEMAP);
            $baseUrl = rtrim($context->finalUrl, '/');

            $indexEntries = [];
            foreach ($chunks as $i => $chunkUrls) {
                $filename = 'sitemap-' . ($i + 1) . '.xml';

                // In index mode, generate() returns the <sitemapindex> itself,
                // so every chunk (including the first) is exposed uniformly
                // through getAdditionalChunks() for the caller to persist.
                $this->additionalChunks[$filename] = $this->buildUrlset($chunkUrls, $context, $homepage);
                $indexEntries[] = $baseUrl . '/' . $filename;
            }

            return $this->buildSitemapIndex($indexEntries);
        }

        return $this->buildUrlset($finalUrls, $context, $homepage);
    }

    private function buildUrlset(array $urls, WebsiteContext $context, string $homepage): string
    {
        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $url) {
            $escapedUrl = htmlspecialchars($url, ENT_XML1, 'UTF-8');
            $depth = $context->pageDepths[$url] ?? 3; // Default to deep if unknown

            $priority = 0.5;
            $changefreq = 'monthly';

            if ($url === $homepage || $url === $context->url) {
                $priority = 1.0;
                $changefreq = 'daily';
            } elseif ($depth === 1) {
                $priority = 0.8;
                $changefreq = 'weekly';
            } elseif ($depth === 2) {
                $priority = 0.6;
                $changefreq = 'weekly';
            }

            $xml[] = "  <url>";
            $xml[] = "    <loc>{$escapedUrl}</loc>";

            // Only emit <lastmod> when the crawler captured a verified
            // last-modified date for this page; never invent one.
            $lastmod = $context->pageDetails[$url]['lastmod'] ?? null;
            if (!empty($lastmod) && strtotime($lastmod) !== false) {
                $iso = date('c', strtotime($lastmod));
                $xml[] = "    <lastmod>{$iso}</lastmod>";
            }

            $xml[] = "    <changefreq>{$changefreq}</changefreq>";
            $xml[] = "    <priority>" . number_format($priority, 1) . "</priority>";
            $xml[] = "  </url>";
        }

        $xml[] = '</urlset>';
        return implode("\n", $xml);
    }

    private function buildSitemapIndex(array $sitemapUrls): string
    {
        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($sitemapUrls as $url) {
            $escapedUrl = htmlspecialchars($url, ENT_XML1, 'UTF-8');
            $xml[] = "  <sitemap>";
            $xml[] = "    <loc>{$escapedUrl}</loc>";
            $xml[] = "  </sitemap>";
        }

        $xml[] = '</sitemapindex>';
        return implode("\n", $xml);
    }

    public function validate(string $content): ValidationResult
    {
        $validator = new SitemapValidator();
        return $validator->validate($content);
    }
    
    public function export(string $content): string
    {
        return $content; // Already XML
    }
}
