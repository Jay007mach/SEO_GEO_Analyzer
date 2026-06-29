<?php
declare(strict_types=1);

namespace OptimAI\Services;

use PDO;

/**
 * TrendEngine
 * Score trends, direction, averages for dashboard charts.
 */
class TrendEngine
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Get score history for a specific category.
     *
     * @return array [{date, score}]
     */
    public function getScoreHistory(int $websiteId, int $days = 30, string $category = 'overall'): array
    {
        $column = $this->categoryToColumn($category);

        $stmt = $this->db->prepare("
            SELECT DATE(audited_at) AS date, {$column} AS score
            FROM audit_history
            WHERE website_id = ?
              AND audited_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY audited_at ASC
        ");
        $stmt->execute([$websiteId, $days]);
        return $stmt->fetchAll();
    }

    /**
     * Get multi-series score history (all categories at once).
     *
     * @return array [{date, overall, seo, geo, security, access, bp}]
     */
    public function getMultiSeriesHistory(int $websiteId, int $days = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                DATE(audited_at) AS date,
                score_overall AS overall,
                score_seo AS seo,
                score_geo AS geo,
                score_security AS security,
                score_access AS access,
                score_bp AS bp
            FROM audit_history
            WHERE website_id = ?
              AND audited_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY audited_at ASC
        ");
        $stmt->execute([$websiteId, $days]);
        return $stmt->fetchAll();
    }

    /**
     * Get trend direction: up, down, or flat.
     *
     * @return array {direction: 'up'|'down'|'flat', delta: float}
     */
    public function getTrendDirection(int $websiteId, string $category = 'overall'): array
    {
        $column = $this->categoryToColumn($category);

        $stmt = $this->db->prepare("
            SELECT {$column} AS score
            FROM audit_history
            WHERE website_id = ?
            ORDER BY audited_at DESC
            LIMIT 2
        ");
        $stmt->execute([$websiteId]);
        $rows = $stmt->fetchAll();

        if (count($rows) < 2) {
            return ['direction' => 'flat', 'delta' => 0];
        }

        $delta = round($rows[0]['score'] - $rows[1]['score'], 2);

        if ($delta > 1) {
            return ['direction' => 'up', 'delta' => $delta];
        } elseif ($delta < -1) {
            return ['direction' => 'down', 'delta' => $delta];
        }
        return ['direction' => 'flat', 'delta' => $delta];
    }

    /**
     * Get average score over a period.
     */
    public function getAverageScore(int $websiteId, string $category = 'overall', int $days = 30): float
    {
        $column = $this->categoryToColumn($category);

        $stmt = $this->db->prepare("
            SELECT AVG({$column}) AS avg_score
            FROM audit_history
            WHERE website_id = ?
              AND audited_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
        $stmt->execute([$websiteId, $days]);
        return round((float) $stmt->fetchColumn(), 1);
    }

    /**
     * Get issue severity distribution for the latest audit of each website.
     */
    public function getIssueSeverityDistribution(): array
    {
        $stmt = $this->db->query("
            SELECT 
                SUM(CASE WHEN ai.severity = 'critical' AND ai.status = 'fail' THEN 1 ELSE 0 END) AS critical_count,
                SUM(CASE WHEN ai.severity = 'warning' AND ai.status = 'fail' THEN 1 ELSE 0 END) AS warning_count,
                SUM(CASE WHEN ai.severity = 'info' AND ai.status = 'fail' THEN 1 ELSE 0 END) AS info_count,
                SUM(CASE WHEN ai.status = 'pass' THEN 1 ELSE 0 END) AS pass_count
            FROM audit_issues ai
            INNER JOIN (
                SELECT MAX(id) AS latest_id FROM audits GROUP BY website_id
            ) latest ON ai.audit_id = latest.latest_id
        ");
        return $stmt->fetch() ?: ['critical_count' => 0, 'warning_count' => 0, 'info_count' => 0, 'pass_count' => 0];
    }

    private function categoryToColumn(string $category): string
    {
        $map = [
            'overall'  => 'score_overall',
            'seo'      => 'score_seo',
            'geo'      => 'score_geo',
            'security' => 'score_security',
            'access'   => 'score_access',
            'bp'       => 'score_bp',
        ];
        return $map[$category] ?? 'score_overall';
    }
}
