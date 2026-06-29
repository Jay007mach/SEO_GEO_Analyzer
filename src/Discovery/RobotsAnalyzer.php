<?php
declare(strict_types=1);

namespace OptimAI\Discovery;

/**
 * Robots Analyzer (Extended)
 * Checks if robots.txt exists, extracts Sitemap URLs, and detects AI bot blocking status.
 */
class RobotsAnalyzer
{
    /**
     * Analyze robots.txt content from pre-fetched data.
     *
     * @param array $fetchResult Result from ParallelFetcher for robots key
     * @return array
     */
    public function analyze(array $fetchResult): array
    {
        $result = [
            'exists' => false,
            'status' => $fetchResult['status'],
            'url' => $fetchResult['url'],
            'sitemaps' => [],
            'content' => '',
        ];

        if ($fetchResult['status'] != 200 || empty($fetchResult['html'])) {
            return $result;
        }

        $result['exists'] = true;
        $result['content'] = $fetchResult['html'];

        $lines = preg_split('/\r\n|\r|\n/', $fetchResult['html']);

        foreach ($lines as $line) {
            $line = trim($line);

            if (stripos($line, 'Sitemap:') === 0) {
                $sitemap = trim(substr($line, 8));
                if (!empty($sitemap)) {
                    $result['sitemaps'][] = $sitemap;
                }
            }
        }

        return $result;
    }

    /**
     * Check AI bot blocking status in robots.txt content.
     * Returns per-bot status for 12 AI bots.
     */
    public function checkAIBots(string $content): array
    {
        $bots = [
            'GPTBot',
            'ClaudeBot',
            'anthropic-ai',
            'PerplexityBot',
            'Google-Extended',
            'CCBot',
            'Bytespider',
            'Applebot-Extended',
            'FacebookBot',
            'Diffbot',
            'YouBot',
            'cohere-ai',
        ];

        $result = [];

        foreach ($bots as $bot) {
            $result[$bot] = [
                'allowed' => true,
                'rule' => 'not mentioned',
            ];
        }

        if (empty(trim($content))) {
            return $result;
        }

        $lines = preg_split('/\r\n|\r|\n/', $content);
        $currentAgents = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if (empty($line) || strpos($line, '#') === 0) {
                continue;
            }

            if (preg_match('/^User-agent:\s*(.+)/i', $line, $m)) {
                $agent = trim($m[1]);
                $currentAgents[] = $agent;
            } elseif (preg_match('/^Disallow:\s*(.*)/i', $line, $m)) {
                $disallowPath = trim($m[1]);

                if ($disallowPath === '/') {
                    foreach ($currentAgents as $agent) {
                        foreach ($bots as $bot) {
                            if (strcasecmp($agent, $bot) === 0) {
                                $result[$bot] = [
                                    'allowed' => false,
                                    'rule' => 'Disallow: /',
                                ];
                            }
                        }

                        if ($agent === '*') {
                            foreach ($bots as $bot) {
                                if ($result[$bot]['rule'] === 'not mentioned') {
                                    $result[$bot] = [
                                        'allowed' => false,
                                        'rule' => 'Disallow: / (via User-agent: *)',
                                    ];
                                }
                            }
                        }
                    }
                }
            } else {
                if (!preg_match('/^(Allow|Crawl-delay|Sitemap):/i', $line)) {
                    $currentAgents = [];
                }
            }
        }

        // Second pass: explicit allow blocks override wildcard
        $lines = preg_split('/\r\n|\r|\n/', $content);
        $currentAgents = [];
        $blockDisallowsRoot = false;
        $inBlock = false;

        foreach ($lines as $line) {
            $line = trim($line);

            if (empty($line) || strpos($line, '#') === 0) {
                if ($inBlock && !empty($currentAgents)) {
                    if (!$blockDisallowsRoot) {
                        foreach ($currentAgents as $agent) {
                            foreach ($bots as $bot) {
                                if (strcasecmp($agent, $bot) === 0) {
                                    if ($result[$bot]['rule'] === 'Disallow: / (via User-agent: *)') {
                                        $result[$bot] = [
                                            'allowed' => true,
                                            'rule' => 'allowed (explicit block)',
                                        ];
                                    }
                                }
                            }
                        }
                    }
                    $currentAgents = [];
                    $blockDisallowsRoot = false;
                    $inBlock = false;
                }
                continue;
            }

            if (preg_match('/^User-agent:\s*(.+)/i', $line, $m)) {
                if (!$inBlock) {
                    $currentAgents = [];
                    $blockDisallowsRoot = false;
                }
                $inBlock = true;
                $currentAgents[] = trim($m[1]);
            } elseif (preg_match('/^Disallow:\s*(.*)/i', $line, $m)) {
                if (trim($m[1]) === '/') {
                    $blockDisallowsRoot = true;
                }
            }
        }

        if ($inBlock && !empty($currentAgents) && !$blockDisallowsRoot) {
            foreach ($currentAgents as $agent) {
                foreach ($bots as $bot) {
                    if (strcasecmp($agent, $bot) === 0) {
                        if ($result[$bot]['rule'] === 'Disallow: / (via User-agent: *)') {
                            $result[$bot] = [
                                'allowed' => true,
                                'rule' => 'allowed (explicit block)',
                            ];
                        }
                    }
                }
            }
        }

        return $result;
    }
}
