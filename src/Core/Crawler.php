<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * Crawler Class
 * Crawls a website using Breadth First Search (BFS).
 * Used for broken link sampling (max 3 pages).
 */
class Crawler
{
    private Downloader $downloader;
    private Parser $parser;
    private URLManager $urlManager;

    public function __construct()
    {
        $this->downloader = new Downloader();
        $this->parser = new Parser();
        $this->urlManager = new URLManager();
    }

    public function crawl(string $startURL, int $maxPages = 20): array
    {
        $queue = [];
        $visited = [];
        $results = [];

        $queue[] = $startURL;

        while (!empty($queue) && count($visited) < $maxPages) {
            $currentURL = array_shift($queue);

            if (in_array($currentURL, $visited)) {
                continue;
            }

            $page = $this->downloader->download($currentURL);
            $visited[] = $currentURL;

            $results[] = [
                "url" => $currentURL,
                "status" => $page["status"],
                "broken" => ($page["status"] >= 400 || $page["status"] === 0)
            ];

            if ($page["status"] !== 200 || empty($page["html"])) {
                continue;
            }

            $links = $this->parser->extractLinks($page["html"]);
            $cleanLinks = $this->urlManager->processLinks($currentURL, $links);

            foreach ($cleanLinks as $link) {
                if (!in_array($link, $visited) && !in_array($link, $queue)) {
                    $queue[] = $link;
                }
            }
        }

        return $results;
    }
}
