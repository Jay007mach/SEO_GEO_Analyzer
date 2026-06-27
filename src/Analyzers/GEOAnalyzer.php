<?php
/*
--------------------------------------------------
GEO Analyzer — 14 Checks

Purpose:
Performs Generative Engine Optimization checks
focused on AI bot accessibility, content structure
for AI consumption, and llms.txt presence.
--------------------------------------------------
*/

class GEOAnalyzer
{

    /**
     * Run all 14 GEO checks.
     *
     * @param array $parsed       Output of Parser::parse()
     * @param array $fetchResults Output of ParallelFetcher::fetchAll()
     * @param array $aiBotStatus  Output of RobotsAnalyzer::checkAIBots()
     * @return array Array of check objects
     */
    public function analyze($parsed, $fetchResults, $aiBotStatus)
    {

        $checks = [];

        // 1. llms.txt Present
        $checks[] = $this->checkLlmsTxt($fetchResults);

        // 2. GPTBot Allowed
        $checks[] = $this->checkBotAllowed($aiBotStatus, 'GPTBot', 'GPTBot Allowed', 'gptbot_allowed', 10);

        // 3. ClaudeBot Allowed (both ClaudeBot AND anthropic-ai)
        $checks[] = $this->checkClaudeBot($aiBotStatus);

        // 4. PerplexityBot Allowed
        $checks[] = $this->checkBotAllowed($aiBotStatus, 'PerplexityBot', 'PerplexityBot Allowed', 'perplexitybot_allowed', 8);

        // 5. Google-Extended Allowed
        $checks[] = $this->checkBotAllowed($aiBotStatus, 'Google-Extended', 'Google-Extended Allowed', 'google_extended', 8);

        // 6. Other AI Bots Allowed
        $checks[] = $this->checkOtherAIBots($aiBotStatus);

        // 7. FAQ Content
        $checks[] = $this->checkFaqContent($parsed);

        // 8. Direct Answer Format
        $checks[] = $this->checkDirectAnswer($parsed);

        // 9. Organization Schema
        $checks[] = $this->checkOrgSchema($parsed);

        // 10. Author Metadata
        $checks[] = $this->checkAuthorMetadata($parsed);

        // 11. Content Depth
        $checks[] = $this->checkContentDepth($parsed);

        // 12. Last-Modified Header
        $checks[] = $this->checkLastModified($fetchResults);

        // 13. Subheadings Count
        $checks[] = $this->checkSubheadings($parsed);

        // 14. llms-full.txt Present
        $checks[] = $this->checkLlmsFullTxt($fetchResults);

        return $checks;

    }

    private function makeSeverity($deduction)
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    private function checkLlmsTxt($fetchResults)
    {
        $maxDed = 15;
        $status = $fetchResults['llms']['status'];

        if ($status == 200) {
            return [
                'id'        => 'llms_txt',
                'name'      => 'llms.txt Present',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'llms.txt is accessible (HTTP 200)',
            ];
        }

        return [
            'id'        => 'llms_txt',
            'name'      => 'llms.txt Present',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'llms.txt not found (HTTP ' . $status . ') — create an llms.txt for AI discoverability',
        ];
    }

    private function checkBotAllowed($aiBotStatus, $botName, $checkName, $checkId, $maxDed)
    {
        $bot = isset($aiBotStatus[$botName]) ? $aiBotStatus[$botName] : ['allowed' => true, 'rule' => 'not mentioned'];

        if ($bot['allowed']) {
            return [
                'id'        => $checkId,
                'name'      => $checkName,
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => "$botName is allowed to crawl (" . $bot['rule'] . ")",
            ];
        }

        return [
            'id'        => $checkId,
            'name'      => $checkName,
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => "$botName is blocked: '" . $bot['rule'] . "'",
        ];
    }

    private function checkClaudeBot($aiBotStatus)
    {
        $maxDed = 10;
        $claude = isset($aiBotStatus['ClaudeBot']) ? $aiBotStatus['ClaudeBot'] : ['allowed' => true, 'rule' => 'not mentioned'];
        $anthropic = isset($aiBotStatus['anthropic-ai']) ? $aiBotStatus['anthropic-ai'] : ['allowed' => true, 'rule' => 'not mentioned'];

        if ($claude['allowed'] && $anthropic['allowed']) {
            return [
                'id'        => 'claudebot_allowed',
                'name'      => 'ClaudeBot Allowed',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Both ClaudeBot and anthropic-ai are allowed',
            ];
        }

        $blocked = [];
        if (!$claude['allowed']) $blocked[] = "ClaudeBot (" . $claude['rule'] . ")";
        if (!$anthropic['allowed']) $blocked[] = "anthropic-ai (" . $anthropic['rule'] . ")";

        return [
            'id'        => 'claudebot_allowed',
            'name'      => 'ClaudeBot Allowed',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'Blocked: ' . implode(', ', $blocked),
        ];
    }

    private function checkOtherAIBots($aiBotStatus)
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
                'id'        => 'other_ai_bots',
                'name'      => 'Other AI Bots Allowed',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'CCBot, Bytespider, YouBot, cohere-ai are all allowed',
            ];
        }

        if ($blockedCount >= 1 && $blockedCount <= 2) {
            return [
                'id'        => 'other_ai_bots',
                'name'      => 'Other AI Bots Allowed',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($warnDed),
                'status'    => 'warning',
                'deduction' => $warnDed,
                'detail'    => $blockedCount . ' bot(s) blocked: ' . implode(', ', $blockedNames),
            ];
        }

        return [
            'id'        => 'other_ai_bots',
            'name'      => 'Other AI Bots Allowed',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => $blockedCount . ' bots blocked: ' . implode(', ', $blockedNames),
        ];
    }

    private function checkFaqContent($parsed)
    {
        $maxDed = 10;

        // Check FAQ schema
        if ($parsed['has_faq_schema']) {
            return [
                'id'        => 'faq_content',
                'name'      => 'FAQ / Q&A Content',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'FAQPage schema detected',
            ];
        }

        // Check headings for question patterns
        $questionPattern = '/\b(what|how|why|is|can|does)\b/i';
        $questionHeadings = 0;
        $allHeadings = array_merge($parsed['h2_tags'], $parsed['h3_tags'], $parsed['h4_tags']);

        foreach ($allHeadings as $heading) {
            if (preg_match($questionPattern, $heading)) {
                $questionHeadings++;
            }
        }

        if ($questionHeadings >= 2) {
            return [
                'id'        => 'faq_content',
                'name'      => 'FAQ / Q&A Content',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => "$questionHeadings question-style headings found (What/How/Why/Is/Can/Does)",
            ];
        }

        return [
            'id'        => 'faq_content',
            'name'      => 'FAQ / Q&A Content',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No FAQ schema and fewer than 2 question-style headings — add Q&A content for AI',
        ];
    }

    private function checkDirectAnswer($parsed)
    {
        $maxDed = 8;
        $first150 = $parsed['first_150_words'];

        if (empty($first150)) {
            return [
                'id'        => 'direct_answer',
                'name'      => 'Direct Answer Format',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'fail',
                'deduction' => $maxDed,
                'detail'    => 'No body text found',
            ];
        }

        // Check if first 150 words contain a sentence ending in period
        if (preg_match('/[A-Z][^.!?]*[.!?]/', $first150)) {
            return [
                'id'        => 'direct_answer',
                'name'      => 'Direct Answer Format',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Content starts with complete sentences suitable for AI extraction',
            ];
        }

        return [
            'id'        => 'direct_answer',
            'name'      => 'Direct Answer Format',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'First 150 words lack complete sentences — AI needs clear, direct answers',
        ];
    }

    private function checkOrgSchema($parsed)
    {
        $maxDed = 8;

        if ($parsed['has_org_schema']) {
            return [
                'id'        => 'org_schema',
                'name'      => 'Organization Schema',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Organization schema markup found',
            ];
        }

        return [
            'id'        => 'org_schema',
            'name'      => 'Organization Schema',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No Organization schema — add structured data for entity recognition by AI',
        ];
    }

    private function checkAuthorMetadata($parsed)
    {
        $maxDed = 6;

        if ($parsed['has_author']) {
            return [
                'id'        => 'author_metadata',
                'name'      => 'Author / Entity Metadata',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Author metadata detected (meta tag or Person schema)',
            ];
        }

        return [
            'id'        => 'author_metadata',
            'name'      => 'Author / Entity Metadata',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No author metadata found — add meta author or Person schema for E-E-A-T',
        ];
    }

    private function checkContentDepth($parsed)
    {
        $maxDed = 6;

        if ($parsed['word_count'] >= 500) {
            return [
                'id'        => 'content_depth',
                'name'      => 'Content Depth for AI',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => $parsed['word_count'] . ' words — sufficient depth for AI understanding',
            ];
        }

        return [
            'id'        => 'content_depth',
            'name'      => 'Content Depth for AI',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => $parsed['word_count'] . ' words — aim for 500+ for AI to extract meaningful answers',
        ];
    }

    private function checkLastModified($fetchResults)
    {
        $maxDed = 5;
        $headers = $fetchResults['main']['headers'];

        if (isset($headers['last-modified']) && !empty($headers['last-modified'])) {
            return [
                'id'        => 'last_modified',
                'name'      => 'Last-Modified Header',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'Last-Modified header present: ' . $headers['last-modified'],
            ];
        }

        return [
            'id'        => 'last_modified',
            'name'      => 'Last-Modified Header',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'No Last-Modified header — helps AI know content freshness',
        ];
    }

    private function checkSubheadings($parsed)
    {
        $maxDed = 3;
        $count = count($parsed['h2_tags']) + count($parsed['h3_tags']);

        if ($count >= 3) {
            return [
                'id'        => 'subheadings_count',
                'name'      => 'Subheadings for AI Parsing',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => "$count subheadings (H2+H3) — good structure for AI parsing",
            ];
        }

        return [
            'id'        => 'subheadings_count',
            'name'      => 'Subheadings for AI Parsing',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => "Only $count subheading(s) — add more H2/H3 tags for AI to parse sections",
        ];
    }

    private function checkLlmsFullTxt($fetchResults)
    {
        $maxDed = 6;
        $status = $fetchResults['llms_full']['status'];

        if ($status == 200) {
            return [
                'id'        => 'llms_full_txt',
                'name'      => 'llms-full.txt Present',
                'category'  => 'GEO',
                'severity'  => $this->makeSeverity($maxDed),
                'status'    => 'pass',
                'deduction' => 0,
                'detail'    => 'llms-full.txt is accessible (HTTP 200)',
            ];
        }

        return [
            'id'        => 'llms_full_txt',
            'name'      => 'llms-full.txt Present',
            'category'  => 'GEO',
            'severity'  => $this->makeSeverity($maxDed),
            'status'    => 'fail',
            'deduction' => $maxDed,
            'detail'    => 'llms-full.txt not found (HTTP ' . $status . ')',
        ];
    }

}
