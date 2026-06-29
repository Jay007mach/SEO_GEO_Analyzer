<?php
declare(strict_types=1);

namespace OptimAI\Reporting;

/**
 * JSONExporter serializes report objects.
 */
class JSONExporter
{
    public function export(array $report): string
    {
        return json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
