<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * RobotsChecker — Robots.txt compliance checker for the crawl engine.
 *
 * Downloads robots.txt once per crawl, parses Disallow/Allow rules,
 * and provides URL-level permission checks. Respects crawl-delay directives.
 */
class RobotsChecker
{
    private string $content = '';
    private array $disallowRules = [];
    private array $allowRules = [];
    private ?float $crawlDelay = null;
    private bool $loaded = false;

    /**
     * Load and parse robots.txt from a base URL.
     */
    public function load(string $baseUrl, FetcherInterface $fetcher, CrawlConfig $config): void
    {
        $robotsUrl = rtrim($baseUrl, '/') . '/robots.txt';

        $response = $fetcher->fetch($robotsUrl, $config);

        if ($response->statusCode === 200 && !empty($response->html)) {
            $this->content = $response->html;
            $this->parseRules($response->html, $config->userAgent);
        }

        $this->loaded = true;
    }

    /**
     * Load from already-fetched content (avoids re-downloading).
     */
    public function loadFromContent(string $content, string $userAgent): void
    {
        $this->content = $content;
        $this->parseRules($content, $userAgent);
        $this->loaded = true;
    }

    /**
     * Check if a URL is allowed by robots.txt rules using longest-match logic.
     */
    public function isAllowed(string $url): bool
    {
        if (!$this->loaded || empty($this->content)) {
            return true; // no robots.txt = everything allowed
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $query = parse_url($url, PHP_URL_QUERY);
        if ($query) {
            $path .= '?' . $query;
        }

        $longestMatchLength = -1;
        $allowed = true; // Default is allow

        // Check allow rules
        foreach ($this->allowRules as $rule) {
            if ($this->matchesRule($path, $rule)) {
                $len = strlen($rule);
                if ($len > $longestMatchLength) {
                    $longestMatchLength = $len;
                    $allowed = true;
                }
            }
        }

        // Check disallow rules
        foreach ($this->disallowRules as $rule) {
            if ($this->matchesRule($path, $rule)) {
                $len = strlen($rule);
                // Disallow only wins if strictly longer than an allow,
                // or if no allow has matched yet (longestMatchLength is -1 or less).
                // If equal length, allow wins.
                if ($len > $longestMatchLength) {
                    $longestMatchLength = $len;
                    $allowed = false;
                }
            }
        }

        return $allowed;
    }

    /**
     * Get the crawl-delay directive value (seconds), or null if not specified.
     */
    public function getCrawlDelay(): ?float
    {
        return $this->crawlDelay;
    }

    /**
     * Get the raw robots.txt content.
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Parse robots.txt rules for the given user-agent.
     */
    public function parseRules(string $content, string $userAgent): void
    {
        $lines = preg_split('/\r\n|\r|\n/', $content);
        $botName = strtolower(preg_replace('/\/.*$/', '', $userAgent));

        $isRelevantBlock = false;
        $inAgentGroup = false;
        
        $this->allowRules = [];
        $this->disallowRules = [];
        $this->crawlDelay = null;

        foreach ($lines as $line) {
            // Strip comments
            if (($pos = strpos($line, '#')) !== false) {
                $line = substr($line, 0, $pos);
            }
            $line = trim($line);

            if (empty($line)) {
                continue; // Blank lines don't necessarily end a block according to modern parsers
            }

            if (preg_match('/^User-agent:\s*(.+)/i', $line, $m)) {
                $agent = strtolower(trim($m[1]));
                if (!$inAgentGroup) {
                    // Start of a new group
                    $isRelevantBlock = false;
                    $inAgentGroup = true;
                }
                
                if ($agent === '*' || stripos($botName, $agent) !== false || stripos($agent, $botName) !== false) {
                    $isRelevantBlock = true;
                }
            } elseif (preg_match('/^Disallow:\s*(.*)/i', $line, $m)) {
                $inAgentGroup = false; // Next user-agent will start a new group
                if ($isRelevantBlock) {
                    $rule = trim($m[1]);
                    if ($rule !== '') {
                        $this->disallowRules[] = $rule;
                    }
                }
            } elseif (preg_match('/^Allow:\s*(.*)/i', $line, $m)) {
                $inAgentGroup = false;
                if ($isRelevantBlock) {
                    $rule = trim($m[1]);
                    if ($rule !== '') {
                        $this->allowRules[] = $rule;
                    }
                }
            } elseif (preg_match('/^Crawl-delay:\s*(\d+\.?\d*)/i', $line, $m)) {
                $inAgentGroup = false;
                if ($isRelevantBlock) {
                    $this->crawlDelay = (float) $m[1];
                }
            } elseif (preg_match('/^(Sitemap|Host):/i', $line)) {
                $inAgentGroup = false;
                // Global directives
            } else {
                $inAgentGroup = false;
                // Unrecognized directive
            }
        }
    }

    /**
     * Check if a path matches a robots.txt rule pattern.
     */
    private function matchesRule(string $path, string $rule): bool
    {
        if (empty($rule)) {
            return false;
        }

        if ($rule === '/') {
            return true;
        }

        // Wildcard matching
        $pattern = preg_quote($rule, '/');
        $pattern = str_replace('\*', '.*', $pattern);
        
        // Handle end-of-string anchor
        if (str_ends_with($pattern, '\$')) {
            $pattern = substr($pattern, 0, -2) . '$';
        }

        return (bool) preg_match('/^' . $pattern . '/i', $path);
    }
}
