<?php
declare(strict_types=1);

namespace OptimAI\Repositories;

use OptimAI\Helpers\URLHelper;

/**
 * WebsiteRepository
 * CRUD for websites within projects.
 * All reads filter by is_deleted = 'N'.
 */
class WebsiteRepository extends BaseRepository
{
    protected string $table = 'websites';

    /**
     * All non-deleted websites for a project.
     */
    public function findByProject(int $projectId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM websites WHERE project_id = ? AND is_deleted = 'N' ORDER BY is_primary DESC, created_at ASC"
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    /**
     * Websites with latest audit scores for project-view page.
     */
    public function findByProjectWithScores(int $projectId): array
    {
        $sql = "
            SELECT 
                w.*,
                (
                    SELECT a.score_overall FROM audits a 
                    WHERE a.website_id = w.id AND a.is_deleted = 'N'
                    ORDER BY a.created_at DESC LIMIT 1
                ) AS latest_score,
                (
                    SELECT a2.created_at FROM audits a2 
                    WHERE a2.website_id = w.id AND a2.is_deleted = 'N'
                    ORDER BY a2.created_at DESC LIMIT 1
                ) AS last_audit_at,
                (
                    SELECT COUNT(*) FROM audits a3 
                    WHERE a3.website_id = w.id AND a3.is_deleted = 'N'
                ) AS audit_count
            FROM websites w
            WHERE w.project_id = ? AND w.is_deleted = 'N'
            ORDER BY w.is_primary DESC, w.created_at ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    /**
     * Update the CMS field after detection.
     */
    public function updateCMS(int $id, string $cms): bool
    {
        return $this->update($id, ['cms' => $cms]);
    }

    /**
     * Extract domain from URL helper.
     */
    public static function extractDomain(string $url): string
    {
        return URLHelper::extractDomain($url);
    }
}
