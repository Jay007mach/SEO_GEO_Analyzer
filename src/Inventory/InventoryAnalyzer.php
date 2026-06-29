<?php
declare(strict_types=1);

namespace OptimAI\Inventory;

/**
 * InventoryAnalyzer parses site structure and crawls page templates.
 */
class InventoryAnalyzer
{
    private PageCollector $collector;
    private InventoryExporter $exporter;

    public function __construct()
    {
        $this->collector = new PageCollector();
        $this->exporter = new InventoryExporter();
    }

    public function analyze(array $crawlResults): array
    {
        $pages = $this->collector->collect($crawlResults);
        return [
            'pages' => $pages,
            'total_pages' => count($pages),
        ];
    }
}
