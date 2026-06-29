<?php
declare(strict_types=1);

namespace OptimAI\Reporting;

/**
 * PDFExporter stub class.
 */
class PDFExporter
{
    public function export(array $report): string
    {
        // Simple HTML representation that can be converted to PDF
        return "<h1>OptimAI SEO & GEO Audit Report</h1><p>URL: {$report['audit']['url']}</p>";
    }
}
