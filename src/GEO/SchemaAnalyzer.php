<?php
declare(strict_types=1);

namespace OptimAI\GEO;

use OptimAI\Core\WebsiteContext;

/**
 * SchemaAnalyzer — checks Organization, Author, and Breadcrumb schema.
 * Now evaluates schema data across all crawled pages via WebsiteContext.
 */
class SchemaAnalyzer
{
    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    /**
     * Check Organization schema across all crawled pages.
     */
    public function checkOrgSchema(WebsiteContext $ctx): array
    {
        $maxDed = 8;

        if ($ctx->hasOrgSchema) {
            return [
                'id'        => 'org_schema',
                'name'      => 'Organization Schema',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Organization schema markup found across site',
            ];
        }

        return [
            'id'        => 'org_schema',
            'name'      => 'Organization Schema',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No Organization schema found on any crawled page — add structured data for entity recognition by AI',
        ];
    }

    /**
     * Check Author/Person metadata across all crawled pages.
     */
    public function checkAuthorMetadata(WebsiteContext $ctx): array
    {
        $maxDed = 6;

        if ($ctx->hasAuthor) {
            return [
                'id'        => 'author_metadata',
                'name'      => 'Author / Entity Metadata',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Author metadata detected (meta tag or Person schema)',
            ];
        }

        return [
            'id'        => 'author_metadata',
            'name'      => 'Author / Entity Metadata',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No author metadata found on any page — add meta author or Person schema for E-E-A-T',
        ];
    }

    /**
     * Check BreadcrumbList schema coverage across crawled pages.
     */
    public function checkBreadcrumbSchema(WebsiteContext $ctx): array
    {
        $maxDed = 4;

        if ($ctx->hasBreadcrumbSchema) {
            return [
                'id'        => 'breadcrumb_schema',
                'name'      => 'Breadcrumb Schema',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'BreadcrumbList schema found — helps AI understand site hierarchy',
            ];
        }

        return [
            'id'        => 'breadcrumb_schema',
            'name'      => 'Breadcrumb Schema',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No BreadcrumbList schema found — add breadcrumb markup for site structure clarity',
        ];
    }
}
