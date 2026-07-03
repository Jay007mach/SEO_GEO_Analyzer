<?php
declare(strict_types=1);

namespace OptimAI\Services;

use PDO;

/**
 * TrendEngine
 * Score trends, direction, averages for dashboard charts.
 * All reads filter by is_deleted = 'N'.
 */
class TrendEngine
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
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
              AND is_deleted = 'N'
            ORDER BY audited_at ASC
        ");
        $stmt->execute([$websiteId, $days]);
        return $stmt->fetchAll();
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
                SELECT MAX(id) AS latest_id FROM audits WHERE is_deleted = 'N' GROUP BY website_id
            ) latest ON ai.audit_id = latest.latest_id
            WHERE ai.is_deleted = 'N'
        ");
        return $stmt->fetch() ?: ['critical_count' => 0, 'warning_count' => 0, 'info_count' => 0, 'pass_count' => 0];
    }

}
