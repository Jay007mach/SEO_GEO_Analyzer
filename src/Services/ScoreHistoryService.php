<?php
declare(strict_types=1);

namespace OptimAI\Services;

use PDO;

/**
 * ScoreHistoryService
 * Records score snapshots for trend tracking.
 */
class ScoreHistoryService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Record a score snapshot after an audit completes.
     */
    public function record(int $auditId, int $websiteId, array $scores, int $totalIssues, int $criticalIssues): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO audit_history
            (website_id, audit_id, score_overall, score_seo, score_geo, score_security, score_access, score_bp, total_issues, critical_issues, audited_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $websiteId,
            $auditId,
            $scores['overall']['score'] ?? null,
            $scores['seo']['score'] ?? null,
            $scores['geo']['score'] ?? null,
            $scores['security']['score'] ?? null,
            $scores['accessibility']['score'] ?? null,
            $scores['best_practices']['score'] ?? null,
            $totalIssues,
            $criticalIssues,
        ]);
    }

}
