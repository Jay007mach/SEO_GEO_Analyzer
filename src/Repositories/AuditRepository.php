<?php
declare(strict_types=1);

namespace OptimAI\Repositories;

/**
 * AuditRepository
 * Queries for audits, issues, recommendations, history.
 */
class AuditRepository extends BaseRepository
{
    protected string $table = 'audits';

    /**
     * Recent audits for a website.
     */
    public function findByWebsite(int $websiteId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM audits WHERE website_id = ? ORDER BY created_at DESC LIMIT ?"
        );
        $stmt->execute([$websiteId, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Recent audits for a project (across all websites).
     */
    public function findByProject(int $projectId, int $limit = 50): array
    {
        $sql = "
            SELECT a.*, w.domain, w.url AS website_url
            FROM audits a
            JOIN websites w ON w.id = a.website_id
            WHERE a.project_id = ?
            ORDER BY a.created_at DESC
            LIMIT ?
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$projectId, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Latest audit for a website.
     */
    public function getLatestForWebsite(int $websiteId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM audits WHERE website_id = ? ORDER BY created_at DESC LIMIT 1"
        );
        $stmt->execute([$websiteId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Recent audits across all projects (for dashboard).
     */
    public function getRecent(int $limit = 10): array
    {
        $sql = "
            SELECT a.*, w.domain, w.url AS website_url, p.name AS project_name, p.color AS project_color
            FROM audits a
            JOIN websites w ON w.id = a.website_id
            JOIN projects p ON p.id = a.project_id
            ORDER BY a.created_at DESC
            LIMIT ?
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get full audit with decoded JSON for audit-view.
     */
    public function getFullAudit(int $auditId): ?array
    {
        $audit = $this->findById($auditId);
        if (!$audit) return null;

        // Decode raw JSON
        if ($audit['raw_json']) {
            $audit['data'] = json_decode($audit['raw_json'], true);
        }

        // Get issues
        $stmt = $this->db->prepare(
            "SELECT * FROM audit_issues WHERE audit_id = ? ORDER BY
             FIELD(severity, 'critical', 'warning', 'info'),
             FIELD(status, 'fail', 'pass'),
             category"
        );
        $stmt->execute([$auditId]);
        $audit['issues'] = $stmt->fetchAll();

        // Get recommendations with status
        $stmt = $this->db->prepare("
            SELECT r.*, COALESCE(rs.status, 'pending') AS resolution_status, rs.resolved_at
            FROM audit_recommendations r
            LEFT JOIN recommendation_status rs ON rs.recommendation_id = r.id
            WHERE r.audit_id = ?
            ORDER BY FIELD(r.priority, 'quick_win', 'high', 'medium', 'low')
        ");
        $stmt->execute([$auditId]);
        $audit['recommendations'] = $stmt->fetchAll();

        return $audit;
    }

    /**
     * Load two audits for comparison.
     */
    public function getForComparison(int $auditIdA, int $auditIdB): array
    {
        return [
            'a' => $this->getFullAudit($auditIdA),
            'b' => $this->getFullAudit($auditIdB),
        ];
    }

    /**
     * Get all audits for a website (for comparison picker).
     */
    public function getAuditList(int $websiteId): array
    {
        $stmt = $this->db->prepare("
            SELECT id, score_overall, total_issues, created_at
            FROM audits
            WHERE website_id = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$websiteId]);
        return $stmt->fetchAll();
    }

    // Issues
    /**
     * Bulk insert audit issues.
     */
    public function insertIssues(array $issues): void
    {
        $sql = "INSERT INTO audit_issues
                (audit_id, website_id, category, check_id, title, severity, status, detail, fix_hint, deduction)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);

        foreach ($issues as $issue) {
            $stmt->execute([
                $issue['audit_id'],
                $issue['website_id'],
                $issue['category'],
                $issue['check_id'],
                $issue['title'],
                $issue['severity'],
                $issue['status'],
                $issue['detail'],
                $issue['fix_hint'] ?? null,
                $issue['deduction'] ?? 0,
            ]);
        }
    }

    // Recommendations
    /**
     * Insert a recommendation and its initial status.
     */
    public function insertRecommendation(array $rec): int
    {
        $sql = "INSERT INTO audit_recommendations
                (audit_id, website_id, issue_id, priority, category, title, description, suggested_fix, estimated_score_increase, effort)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $rec['audit_id'],
            $rec['website_id'],
            $rec['issue_id'] ?? null,
            $rec['priority'],
            $rec['category'],
            $rec['title'],
            $rec['description'],
            $rec['suggested_fix'] ?? null,
            $rec['estimated_score_increase'] ?? 0,
            $rec['effort'] ?? 'medium',
        ]);
        $recId = (int) $this->db->lastInsertId();

        // Create initial status
        $this->db->prepare(
            "INSERT INTO recommendation_status (recommendation_id, website_id, status) VALUES (?, ?, 'pending')"
        )->execute([$recId, $rec['website_id']]);

        return $recId;
    }

    /**
     * Toggle recommendation status.
     */
    public function toggleRecommendation(int $recommendationId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM recommendation_status WHERE recommendation_id = ?"
        );
        $stmt->execute([$recommendationId]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['error' => 'Not found'];
        }

        $newStatus = $row['status'] === 'pending' ? 'resolved' : 'pending';
        $resolvedAt = $newStatus === 'resolved' ? date('Y-m-d H:i:s') : null;

        $this->db->prepare(
            "UPDATE recommendation_status SET status = ?, resolved_at = ? WHERE recommendation_id = ?"
        )->execute([$newStatus, $resolvedAt, $recommendationId]);

        return ['status' => $newStatus, 'resolved_at' => $resolvedAt];
    }

    // Dashboard KPIs
    /**
     * Get dashboard KPI stats.
     */
    public function getDashboardStats(): array
    {
        // Total audits
        $totalAudits = $this->count();

        // Average overall score
        $stmt = $this->db->query("SELECT AVG(score_overall) FROM audits");
        $avgScore = round((float) $stmt->fetchColumn(), 1);

        // Total critical issues (from latest audit per website)
        $stmt = $this->db->query("
            SELECT COALESCE(SUM(a.critical_issues), 0)
            FROM audits a
            INNER JOIN (
                SELECT website_id, MAX(created_at) AS max_created
                FROM audits GROUP BY website_id
            ) latest ON a.website_id = latest.website_id AND a.created_at = latest.max_created
        ");
        $criticalIssues = (int) $stmt->fetchColumn();

        // Resolved recommendations
        $stmt = $this->db->query("SELECT COUNT(*) FROM recommendation_status WHERE status = 'resolved'");
        $resolvedRecs = (int) $stmt->fetchColumn();

        $stmt = $this->db->query("SELECT COUNT(*) FROM recommendation_status");
        $totalRecs = (int) $stmt->fetchColumn();

        return [
            'total_audits'    => $totalAudits,
            'avg_score'       => $avgScore,
            'critical_issues' => $criticalIssues,
            'resolved_recs'   => $resolvedRecs,
            'total_recs'      => $totalRecs,
        ];
    }

    /**
     * Filter audits for the audits list page.
     */
    public function filterAudits(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['project_id'])) {
            $where[] = 'a.project_id = ?';
            $params[] = $filters['project_id'];
        }
        if (!empty($filters['website_id'])) {
            $where[] = 'a.website_id = ?';
            $params[] = $filters['website_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'a.created_at >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'a.created_at <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT a.*, w.domain, w.url AS website_url, p.name AS project_name, p.color AS project_color
            FROM audits a
            JOIN websites w ON w.id = a.website_id
            JOIN projects p ON p.id = a.project_id
            {$whereClause}
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?
        ";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
