<?php
/*
--------------------------------------------------
Robots Analyzer (Extended)

Purpose:
1. Check if robots.txt exists.
2. Read its content.
3. Extract Sitemap URLs.
4. NEW: Detect AI bot blocking status.

Fix: CRLF line endings handled with preg_split.
--------------------------------------------------
*/

class RobotsAnalyzer
{

    /**
     * Analyze robots.txt content from pre-fetched data.
     *
     * @param array $fetchResult Result from ParallelFetcher for robots key
     * @return array
     */
    public function analyze($fetchResult)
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

        // FIX: handle CRLF, CR, and LF line endings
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
     *
     * Returns per-bot status for 12 AI bots.
     * A bot NOT mentioned = allowed.
     * Only explicit "Disallow: /" under its User-agent block = blocked.
     *
     * @param string $content robots.txt content
     * @return array Keyed by bot name
     */
    public function checkAIBots($content)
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

        // Parse robots.txt into user-agent blocks
        $lines = preg_split('/\r\n|\r|\n/', $content);
        $currentAgents = [];

        foreach ($lines as $line) {

            $line = trim($line);

            // Skip comments and empty lines
            if (empty($line) || strpos($line, '#') === 0) {
                continue;
            }

            // Check for User-agent directive
            if (preg_match('/^User-agent:\s*(.+)/i', $line, $m)) {

                $agent = trim($m[1]);

                // If this is a new block (previous line wasn't a User-agent),
                // we start fresh. But consecutive User-agent lines share the block.
                $currentAgents[] = $agent;

            } elseif (preg_match('/^Disallow:\s*(.*)/i', $line, $m)) {

                $disallowPath = trim($m[1]);

                if ($disallowPath === '/') {

                    // Check if any of the current agents match our AI bots
                    foreach ($currentAgents as $agent) {

                        foreach ($bots as $bot) {
                            if (strcasecmp($agent, $bot) === 0) {
                                $result[$bot] = [
                                    'allowed' => false,
                                    'rule' => 'Disallow: /',
                                ];
                            }
                        }

                        // Also check wildcard
                        if ($agent === '*') {
                            // Wildcard blocks all bots that aren't specifically allowed
                            // But we only mark bots as blocked by wildcard if they don't
                            // have their own specific User-agent block allowing them
                            foreach ($bots as $bot) {
                                // Only set if still "not mentioned"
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
                // Any non-User-agent, non-Disallow line resets the agent context
                // (except Allow, Crawl-delay, etc. which are part of the same block)
                if (!preg_match('/^(Allow|Crawl-delay|Sitemap):/i', $line)) {
                    $currentAgents = [];
                }
            }

        }

        // Second pass: if a bot has its own User-agent block with no Disallow: /,
        // it should override wildcard blocking.
        // We need to check if bots have explicit blocks that allow them.
        $lines = preg_split('/\r\n|\r|\n/', $content);
        $currentAgents = [];
        $blockDisallowsRoot = false;
        $inBlock = false;

        foreach ($lines as $idx => $line) {

            $line = trim($line);

            if (empty($line) || strpos($line, '#') === 0) {
                // Empty line can signal end of block
                if ($inBlock && !empty($currentAgents)) {
                    // End of block — if no Disallow: /, then these agents are explicitly allowed
                    if (!$blockDisallowsRoot) {
                        foreach ($currentAgents as $agent) {
                            foreach ($bots as $bot) {
                                if (strcasecmp($agent, $bot) === 0) {
                                    // This bot has its own block without Disallow: /
                                    // Override wildcard blocking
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

        // Handle last block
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
