<?php
declare(strict_types=1);

namespace OptimAI\Inventory;

/**
 * PageCollector collects crawled pages and links.
 */
class PageCollector
{
    public function collect(array $crawlResults): array
    {
        $pages = [];
        foreach ($crawlResults as $res) {
            $pages[] = [
                'url' => $res['url'],
                'status' => $res['status'],
                'type' => 'html',
            ];
        }
        return $pages;
    }
}
