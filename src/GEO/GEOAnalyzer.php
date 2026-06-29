<?php
declare(strict_types=1);

namespace OptimAI\GEO;

/**
 * GEO Analyzer — 14 Checks.
 * Coordinates Generative Engine Optimization checks.
 */
class GEOAnalyzer
{
    private SchemaAnalyzer $schemaAnalyzer;
    private OpenGraphAnalyzer $openGraphAnalyzer;
    private TwitterCardAnalyzer $twitterCardAnalyzer;
    private AIVisibilityAnalyzer $aiVisibilityAnalyzer;

    public function __construct()
    {
        $this->schemaAnalyzer = new SchemaAnalyzer();
        $this->openGraphAnalyzer = new OpenGraphAnalyzer();
        $this->twitterCardAnalyzer = new TwitterCardAnalyzer();
        $this->aiVisibilityAnalyzer = new AIVisibilityAnalyzer();
    }

    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    /**
     * Run all 14 GEO checks.
     */
    public function analyze(array $parsed, array $fetchResults, array $aiBotStatus): array
    {
        $checks = [];

        // 1. llms.txt Present
        $checks[] = $this->checkLlmsTxt($fetchResults);

        // AIVisibility checks
        $checks[] = $this->aiVisibilityAnalyzer->checkBotAllowed($aiBotStatus, 'GPTBot', 'GPTBot Allowed', 'gptbot_allowed', 10);
        $checks[] = $this->aiVisibilityAnalyzer->checkClaudeBot($aiBotStatus);
        $checks[] = $this->aiVisibilityAnalyzer->checkBotAllowed($aiBotStatus, 'PerplexityBot', 'PerplexityBot Allowed', 'perplexitybot_allowed', 8);
        $checks[] = $this->aiVisibilityAnalyzer->checkBotAllowed($aiBotStatus, 'Google-Extended', 'Google-Extended Allowed', 'google_extended', 8);
        $checks[] = $this->aiVisibilityAnalyzer->checkOtherAIBots($aiBotStatus);

        // Local semantic depth/structure checks
        $checks[] = $this->checkFaqContent($parsed);
        $checks[] = $this->checkDirectAnswer($parsed);

        // Schema checks
        $checks[] = $this->schemaAnalyzer->checkOrgSchema($parsed);
        $checks[] = $this->schemaAnalyzer->checkAuthorMetadata($parsed);

        // Direct answer/content depth checks
        $checks[] = $this->checkContentDepth($parsed);
        $checks[] = $this->checkLastModified($fetchResults);
        $checks[] = $this->checkSubheadings($parsed);

        // 14. llms-full.txt Present
        $checks[] = $this->checkLlmsFullTxt($fetchResults);

        return $checks;
    }

    private function checkLlmsTxt(array $fetchResults): array
    {
        $maxDed = 15;
        $status = $fetchResults['llms']['status'];

        if ($status === 200) {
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

    private function checkFaqContent(array $parsed): array
    {
        $maxDed = 10;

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

    private function checkDirectAnswer(array $parsed): array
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

    private function checkContentDepth(array $parsed): array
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

    private function checkLastModified(array $fetchResults): array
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

    private function checkSubheadings(array $parsed): array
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

    private function checkLlmsFullTxt(array $fetchResults): array
    {
        $maxDed = 6;
        $status = $fetchResults['llms_full']['status'];

        if ($status === 200) {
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
