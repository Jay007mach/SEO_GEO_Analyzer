<?php
declare(strict_types=1);

namespace OptimAI\Services;

use PDO;

/**
 * AIVisibilityService
 * Records AI bot access status per audit for tracking visibility trends over time.
 */
class AIVisibilityService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Record AI visibility snapshot from audit data.
     */
    public function record(int $auditId, int $websiteId, array $auditData): void
    {
        $bots = $auditData['robots_analysis']['ai_bots'] ?? [];
        $pageSummary = $auditData['page_summary'] ?? [];

        $gptbot = $bots['GPTBot']['allowed'] ?? null;
        $claudebot = $bots['ClaudeBot']['allowed'] ?? null;
        $perplexity = $bots['PerplexityBot']['allowed'] ?? null;
        $googleExt = $bots['Google-Extended']['allowed'] ?? null;

        $llmsTxt = !empty($pageSummary['has_llms_txt']) ? 1 : 0;
        $llmsFull = !empty($pageSummary['has_llms_full_txt']) ? 1 : 0;

        $schemaTypes = $pageSummary['schema_types'] ?? [];
        $structuredScore = $this->calculateStructuredDataScore($schemaTypes, $auditData);

        $stmt = $this->db->prepare("
            INSERT INTO ai_visibility
            (website_id, audit_id, gptbot_allowed, claudebot_allowed, perplexity_allowed,
             google_ext_allowed, llms_txt_exists, llms_full_exists, schema_types,
             structured_data_score, checked_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $websiteId,
            $auditId,
            $gptbot !== null ? (int) $gptbot : null,
            $claudebot !== null ? (int) $claudebot : null,
            $perplexity !== null ? (int) $perplexity : null,
            $googleExt !== null ? (int) $googleExt : null,
            $llmsTxt,
            $llmsFull,
            json_encode($schemaTypes),
            $structuredScore,
        ]);
    }

    /**
     * Get AI visibility history for a website.
     */
    public function getHistory(int $websiteId, int $limit = 20): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM ai_visibility
            WHERE website_id = ?
            ORDER BY checked_at DESC
            LIMIT ?
        ");
        $stmt->execute([$websiteId, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get latest AI visibility snapshot.
     */
    public function getLatest(int $websiteId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM ai_visibility
            WHERE website_id = ?
            ORDER BY checked_at DESC
            LIMIT 1
        ");
        $stmt->execute([$websiteId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function calculateStructuredDataScore(array $schemaTypes, array $auditData): int
    {
        $score = 0;

        if (!empty($schemaTypes)) $score += 20;

        if ($this->hasSchemaType($schemaTypes, ['Organization', 'LocalBusiness', 'Corporation'])) {
            $score += 20;
        }

        if ($this->hasSchemaType($schemaTypes, ['WebSite'])) {
            $score += 15;
        }

        if ($this->hasSchemaType($schemaTypes, ['BreadcrumbList'])) {
            $score += 15;
        }

        if ($this->hasSchemaType($schemaTypes, ['FAQPage', 'HowTo'])) {
            $score += 15;
        }

        if ($this->hasSchemaType($schemaTypes, ['Product', 'Article', 'BlogPosting', 'NewsArticle'])) {
            $score += 15;
        }

        return min(100, $score);
    }

    private function hasSchemaType(array $schemaTypes, array $targets): bool
    {
        foreach ($targets as $target) {
            foreach ($schemaTypes as $type) {
                if (stripos($type, $target) !== false) {
                    return true;
                }
            }
        }
        return false;
    }
}
