<?php
declare(strict_types=1);

namespace OptimAI\GEO;

/**
 * AIVisibilityAnalyzer checks block permissions for 12 AI bots.
 */
class AIVisibilityAnalyzer
{
    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    public function checkBotAllowed(array $aiBotStatus, string $botName, string $checkName, string $checkId, int $maxDed): array
    {
        $bot = $aiBotStatus[$botName] ?? ['allowed' => true, 'rule' => 'not mentioned'];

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

    public function checkClaudeBot(array $aiBotStatus): array
    {
        $maxDed = 10;
        $claude = $aiBotStatus['ClaudeBot'] ?? ['allowed' => true, 'rule' => 'not mentioned'];
        $anthropic = $aiBotStatus['anthropic-ai'] ?? ['allowed' => true, 'rule' => 'not mentioned'];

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

    public function checkOtherAIBots(array $aiBotStatus): array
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
}
