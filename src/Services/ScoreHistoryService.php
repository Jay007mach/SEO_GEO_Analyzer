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

    /**
     * Get score history for trend charts.
     *
     * @return array [{audited_at, score_overall, score_seo, ...}]
     */
    public function getHistory(int $websiteId, int $days = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT audited_at, score_overall, score_seo, score_geo,
                   score_security, score_access, score_bp,
                   total_issues, critical_issues
            FROM audit_history
            WHERE website_id = ?
              AND audited_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY audited_at ASC
        ");
        $stmt->execute([$websiteId, $days]);
        return $stmt->fetchAll();
    }

    /**
     * Get latest two scores for trend arrows.
     *
     * @return array {current: {...}, previous: {...}, deltas: {...}}
     */
    public function getLatestTwo(int $websiteId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM audit_history
            WHERE website_id = ?
            ORDER BY audited_at DESC
            LIMIT 2
        ");
        $stmt->execute([$websiteId]);
        $rows = $stmt->fetchAll();

        $current = $rows[0] ?? null;
        $previous = $rows[1] ?? null;

        $deltas = [];
        if ($current && $previous) {
            $fields = ['score_overall', 'score_seo', 'score_geo', 'score_security', 'score_access', 'score_bp'];
            foreach ($fields as $f) {
                $deltas[$f] = round(($current[$f] ?? 0) - ($previous[$f] ?? 0), 2);
            }
        }

        return [
            'current'  => $current,
            'previous' => $previous,
            'deltas'   => $deltas,
        ];
    }
}
