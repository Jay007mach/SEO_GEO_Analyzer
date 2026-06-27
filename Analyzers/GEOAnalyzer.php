<?php
declare(strict_types=1);

namespace Analyzers;

use Analyzers\Interfaces\AnalyzerInterface;

class GEOAnalyzer implements AnalyzerInterface
{
    /**
     * Run all 14 GEO checks.
     *
     * @param mixed ...$args [$parsed, $fetchResults, $aiBotStatus]
     * @return array
     */
    public function analyze(...$args): array
    {
        [$parsed, $fetchResults, $aiBotStatus] = $args;

        $checks = [];

        $checks[] = $this->checkLlmsTxt($fetchResults);
        $checks[] = $this->checkBotAllowed($aiBotStatus, 'GPTBot', 'GPTBot Allowed', 'gptbot_allowed', 10);
        $checks[] = $this->checkClaudeBot($aiBotStatus);
        $checks[] = $this->checkBotAllowed($aiBotStatus, 'PerplexityBot', 'PerplexityBot Allowed', 'perplexitybot_allowed', 8);
        $checks[] = $this->checkBotAllowed($aiBotStatus, 'Google-Extended', 'Google-Extended Allowed', 'google_extended', 8);
        $checks[] = $this->checkOtherAIBots($aiBotStatus);
        $checks[] = $this->checkFaqContent($parsed);
        $checks[] = $this->checkDirectAnswer($parsed);
        $checks[] = $this->checkOrgSchema($parsed);
        $checks[] = $this->checkAuthorMetadata($parsed);
        $checks[] = $this->checkContentDepth($parsed);
        $checks[] = $this->checkLastModified($fetchResults);
        $checks[] = $this->checkSubheadings($parsed);
        $checks[] = $this->checkLlmsFullTxt($fetchResults);

        return $checks;
    }

    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    private function checkLlmsTxt(array $fetchResults): array
    {
        $maxDed = 15;
        $status = $fetchResults['llms']['status'] ?? 0;

        if ($status == 200) {
            return [
                'id' => 'llms_txt', 'name' => 'llms.txt Present', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'llms.txt is accessible (HTTP 200)',
            ];
        }

        return [
            'id' => 'llms_txt', 'name' => 'llms.txt Present', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => "llms.txt not found (HTTP $status) — create an llms.txt for AI discoverability",
        ];
    }

    private function checkBotAllowed(array $aiBotStatus, string $botName, string $checkName, string $checkId, int $maxDed): array
    {
        $bot = $aiBotStatus[$botName] ?? ['allowed' => true, 'rule' => 'not mentioned'];

        if ($bot['allowed']) {
            return [
                'id' => $checkId, 'name' => $checkName, 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => "$botName is allowed to crawl (" . $bot['rule'] . ")",
            ];
        }

        return [
            'id' => $checkId, 'name' => $checkName, 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => "$botName is blocked: '" . $bot['rule'] . "'",
        ];
    }

    private function checkClaudeBot(array $aiBotStatus): array
    {
        $maxDed = 10;
        $claude = $aiBotStatus['ClaudeBot'] ?? ['allowed' => true, 'rule' => 'not mentioned'];
        $anthropic = $aiBotStatus['anthropic-ai'] ?? ['allowed' => true, 'rule' => 'not mentioned'];

        if ($claude['allowed'] && $anthropic['allowed']) {
            return [
                'id' => 'claudebot_allowed', 'name' => 'ClaudeBot Allowed', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Both ClaudeBot and anthropic-ai are allowed',
            ];
        }

        $blocked = [];
        if (!$claude['allowed']) $blocked[] = "ClaudeBot (" . $claude['rule'] . ")";
        if (!$anthropic['allowed']) $blocked[] = "anthropic-ai (" . $anthropic['rule'] . ")";

        return [
            'id' => 'claudebot_allowed', 'name' => 'ClaudeBot Allowed', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'Blocked: ' . implode(', ', $blocked),
        ];
    }

    private function checkOtherAIBots(array $aiBotStatus): array
    {
        $maxDed = 5;
        $warnDed = 2;
        $otherBots = ['CCBot', 'Bytespider', 'YouBot', 'cohere-ai'];
        $blockedCount = 0;
        $blockedNames = [];

        foreach ($otherBots as $bot) {
            if (isset($aiBotStatus[$bot]) && !$aiBotStatus[$bot]['allowed']) {
                $blockedCount++;
                $blockedNames[] = $bot;
            }
        }

        if ($blockedCount === 0) {
            return [
                'id' => 'other_ai_bots', 'name' => 'Other AI Bots Allowed', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'CCBot, Bytespider, YouBot, cohere-ai are all allowed',
            ];
        }

        if ($blockedCount <= 2) {
            return [
                'id' => 'other_ai_bots', 'name' => 'Other AI Bots Allowed', 'category' => 'GEO',
                'severity' => $this->makeSeverity($warnDed), 'status' => 'warning',
                'deduction' => $warnDed, 'detail' => "$blockedCount bot(s) blocked: " . implode(', ', $blockedNames),
            ];
        }

        return [
            'id' => 'other_ai_bots', 'name' => 'Other AI Bots Allowed', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => "$blockedCount bots blocked: " . implode(', ', $blockedNames),
        ];
    }

    private function checkFaqContent(array $parsed): array
    {
        $maxDed = 10;

        if ($parsed['has_faq_schema'] ?? false) {
            return [
                'id' => 'faq_content', 'name' => 'FAQ / Q&A Content', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'FAQPage schema detected',
            ];
        }

        $questionPattern = '/\b(what|how|why|is|can|does)\b/i';
        $questionHeadings = 0;
        $allHeadings = array_merge($parsed['h2_tags'] ?? [], $parsed['h3_tags'] ?? [], $parsed['h4_tags'] ?? []);

        foreach ($allHeadings as $heading) {
            if (preg_match($questionPattern, $heading)) {
                $questionHeadings++;
            }
        }

        if ($questionHeadings >= 2) {
            return [
                'id' => 'faq_content', 'name' => 'FAQ / Q&A Content', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => "$questionHeadings question-style headings found (What/How/Why/Is/Can/Does)",
            ];
        }

        return [
            'id' => 'faq_content', 'name' => 'FAQ / Q&A Content', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'No FAQ schema and fewer than 2 question-style headings — add Q&A content for AI',
        ];
    }

    private function checkDirectAnswer(array $parsed): array
    {
        $maxDed = 8;
        $first150 = $parsed['first_150_words'] ?? '';

        if (empty($first150)) {
            return [
                'id' => 'direct_answer', 'name' => 'Direct Answer Format', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
                'deduction' => $maxDed, 'detail' => 'No body text found',
            ];
        }

        if (preg_match('/[A-Z][^.!?]*[.!?]/', $first150)) {
            return [
                'id' => 'direct_answer', 'name' => 'Direct Answer Format', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Content starts with complete sentences suitable for AI extraction',
            ];
        }

        return [
            'id' => 'direct_answer', 'name' => 'Direct Answer Format', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'First 150 words lack complete sentences — AI needs clear, direct answers',
        ];
    }

    private function checkOrgSchema(array $parsed): array
    {
        $maxDed = 8;

        if ($parsed['has_org_schema'] ?? false) {
            return [
                'id' => 'org_schema', 'name' => 'Organization Schema', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Organization schema markup found',
            ];
        }

        return [
            'id' => 'org_schema', 'name' => 'Organization Schema', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'No Organization schema — add structured data for entity recognition by AI',
        ];
    }

    private function checkAuthorMetadata(array $parsed): array
    {
        $maxDed = 6;

        if ($parsed['has_author'] ?? false) {
            return [
                'id' => 'author_metadata', 'name' => 'Author / Entity Metadata', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Author metadata detected (meta tag or Person schema)',
            ];
        }

        return [
            'id' => 'author_metadata', 'name' => 'Author / Entity Metadata', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'No author metadata found — add meta author or Person schema for E-E-A-T',
        ];
    }

    private function checkContentDepth(array $parsed): array
    {
        $maxDed = 6;
        $wordCount = $parsed['word_count'] ?? 0;

        if ($wordCount >= 500) {
            return [
                'id' => 'content_depth', 'name' => 'Content Depth for AI', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => "$wordCount words — sufficient depth for AI understanding",
            ];
        }

        return [
            'id' => 'content_depth', 'name' => 'Content Depth for AI', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => "$wordCount words — aim for 500+ for AI to extract meaningful answers",
        ];
    }

    private function checkLastModified(array $fetchResults): array
    {
        $maxDed = 5;
        $headers = $fetchResults['main']['headers'] ?? [];

        if (isset($headers['last-modified']) && !empty($headers['last-modified'])) {
            return [
                'id' => 'last_modified', 'name' => 'Last-Modified Header', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Last-Modified header present: ' . $headers['last-modified'],
            ];
        }

        return [
            'id' => 'last_modified', 'name' => 'Last-Modified Header', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'No Last-Modified header — helps AI know content freshness',
        ];
    }

    private function checkSubheadings(array $parsed): array
    {
        $maxDed = 3;
        $count = count($parsed['h2_tags'] ?? []) + count($parsed['h3_tags'] ?? []);

        if ($count >= 3) {
            return [
                'id' => 'subheadings_count', 'name' => 'Subheadings for AI Parsing', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => "$count subheadings (H2+H3) — good structure for AI parsing",
            ];
        }

        return [
            'id' => 'subheadings_count', 'name' => 'Subheadings for AI Parsing', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => "Only $count subheading(s) — add more H2/H3 tags for AI to parse sections",
        ];
    }

    private function checkLlmsFullTxt(array $fetchResults): array
    {
        $maxDed = 6;
        $status = $fetchResults['llms_full']['status'] ?? 0;

        if ($status == 200) {
            return [
                'id' => 'llms_full_txt', 'name' => 'llms-full.txt Present', 'category' => 'GEO',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'llms-full.txt is accessible (HTTP 200)',
            ];
        }

        return [
            'id' => 'llms_full_txt', 'name' => 'llms-full.txt Present', 'category' => 'GEO',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => "llms-full.txt not found (HTTP $status)",
        ];
    }
}
