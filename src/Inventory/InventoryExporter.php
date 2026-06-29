<?php
declare(strict_types=1);

namespace OptimAI\Inventory;

/**
 * Exporter helper to dump website inventory to CSV or JSON formats.
 */
class InventoryExporter
{
    public function toCSV(array $pages): string
    {
        $out = fopen('php://temp', 'w+');
        fputcsv($out, ['URL', 'Status', 'Type']);
        foreach ($pages as $p) {
            fputcsv($out, [$p['url'], $p['status'], $p['type']]);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return $csv !== false ? $csv : '';
    }

    public function toJSON(array $pages): string
    {
        return json_encode($pages, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
