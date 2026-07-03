<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Context;

/**
 * WebsiteContext
 * 
 * A strongly-typed Data Transfer Object containing all verified
 * information collected during the website analysis.
 */
class WebsiteContext
{
    public string $url = '';
    public string $finalUrl = '';
    public string $domain = '';
    public ?string $cms = null;
    public string $title = '';
    public string $metaDescription = '';
    public ?string $language = null;
    public ?string $canonical = null;
    
    // Core Crawl Data
    public string $crawlJobId = '';
    public array $pageDepths = []; // [url => depth]
    public array $pageDetails = []; // [url => [status_code, canonical, noindex]]
    public bool $hasProductSchema = false;
    public array $products = []; // raw Product JSON-LD entries discovered during crawl
    public array $crawlStats = []; // raw crawl_stats array
    
    // Arrays containing parsed details
    public array $organization = []; // phone, address, logo, email, social links
    
    public array $internalLinks = [];
    public array $externalLinks = [];
    public array $detectedApis = [];
    public array $detectedAdminPaths = [];
    public array $detectedLoginPaths = [];
    public array $detectedSitemaps = [];
    
    public string $existingRobotsTxt = '';
    public array $jsonLd = [];
    public array $schemaTypes = [];
    public array $images = [];
    public array $breadcrumbs = [];
    public array $headings = [];
    
    // Issue sets
    public array $seoIssues = [];
    public array $geoIssues = [];
    public array $securityIssues = [];
    public array $accessibilityIssues = [];
    
    public array $recommendations = [];
}
