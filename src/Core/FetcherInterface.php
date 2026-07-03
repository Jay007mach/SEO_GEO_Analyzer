<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * FetcherInterface — Abstraction for HTTP page fetching.
 *
 * Implementations include CurlFetcher (PHP-native) and ScraplingFetcher (Python bridge).
 * This interface allows the project to swap fetching backends without modifying
 * any business logic, analyzers, or the crawl engine itself.
 */
interface FetcherInterface
{
    /**
     * Fetch a single URL and return a structured response.
     *
     * @param string      $url    The URL to fetch.
     * @param CrawlConfig $config Crawl configuration for timeouts, user-agent, etc.
     * @return PageResponse
     */
    public function fetch(string $url, CrawlConfig $config): PageResponse;

    /**
     * Fetch multiple URLs concurrently, invoking a callback upon completion of each.
     * The iterator should yield URLs to fetch. The fetcher manages a concurrency pool.
     * 
     * @param iterable    $urls       An iterable (e.g. Generator) yielding string URLs.
     * @param CrawlConfig $config     Crawl configuration.
     * @param callable    $onComplete function(PageResponse $response): void
     */
    public function fetchPool(iterable $urls, CrawlConfig $config, callable $onComplete): void;
}
