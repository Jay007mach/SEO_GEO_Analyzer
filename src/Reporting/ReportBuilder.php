<?php
declare(strict_types=1);

namespace OptimAI\Reporting;

/**
 * ReportBuilder aggregates audit results into a cohesive data structure.
 */
class ReportBuilder
{
    public function build(array $auditData, array $checks): array
    {
        return [
            'audit'  => $auditData,
            'checks' => $checks,
            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }
}
