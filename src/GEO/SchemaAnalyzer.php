<?php
declare(strict_types=1);

namespace OptimAI\GEO;

/**
 * SchemaAnalyzer checks for Organization and Author schema metadata.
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

    public function checkOrgSchema(array $parsed): array
    {
        $maxDed = 8;

        if ($parsed['has_org_schema']) {
            return [
                'id'        => 'org_schema',
                'name'      => 'Organization Schema',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Organization schema markup found',
            ];
        }

        return [
            'id'        => 'org_schema',
            'name'      => 'Organization Schema',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No Organization schema — add structured data for entity recognition by AI',
        ];
    }

    public function checkAuthorMetadata(array $parsed): array
    {
        $maxDed = 6;

        if ($parsed['has_author']) {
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
            'detail'    => 'No author metadata found — add meta author or Person schema for E-E-A-T',
        ];
    }
}
