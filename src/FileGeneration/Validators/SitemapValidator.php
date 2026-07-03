<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Validators;

class SitemapValidator
{
    public function validate(string $content): ValidationResult
    {
        $result = new ValidationResult();
        
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $loaded = $dom->loadXML($content);
        
        if (!$loaded) {
            $errors = libxml_get_errors();
            foreach ($errors as $error) {
                $result->addError("XML Parse Error: " . trim($error->message));
            }
            libxml_clear_errors();
            return $result;
        }
        
        $rootName = $dom->documentElement->localName ?? '';

        if ($rootName === 'sitemapindex') {
            $sitemaps = $dom->getElementsByTagName('sitemap');
            if ($sitemaps->length === 0) {
                $result->addError("No <sitemap> elements found in sitemap index.");
            }

            $locs = [];
            foreach ($sitemaps as $sitemapNode) {
                $locNodes = $sitemapNode->getElementsByTagName('loc');
                if ($locNodes->length === 0) {
                    $result->addError("Missing <loc> element inside <sitemap> block.");
                    continue;
                }

                $loc = trim($locNodes->item(0)->textContent);
                if (empty($loc) || !filter_var($loc, FILTER_VALIDATE_URL)) {
                    $result->addError("Invalid URL found in <loc>: {$loc}");
                }

                if (in_array($loc, $locs)) {
                    $result->addError("Duplicate sitemap URL found in index: {$loc}");
                }
                $locs[] = $loc;
            }

            return $result;
        }

        $urls = $dom->getElementsByTagName('url');
        if ($urls->length === 0) {
            $result->addError("No <url> elements found in sitemap.");
        }
        
        $locs = [];
        foreach ($urls as $urlNode) {
            $locNodes = $urlNode->getElementsByTagName('loc');
            if ($locNodes->length === 0) {
                $result->addError("Missing <loc> element inside <url> block.");
                continue;
            }
            
            $loc = trim($locNodes->item(0)->textContent);
            if (empty($loc) || !filter_var($loc, FILTER_VALIDATE_URL)) {
                $result->addError("Invalid URL found in <loc>: {$loc}");
            }
            
            if (in_array($loc, $locs)) {
                $result->addError("Duplicate URL found in sitemap: {$loc}");
            }
            $locs[] = $loc;
        }
        
        return $result;
    }
}
