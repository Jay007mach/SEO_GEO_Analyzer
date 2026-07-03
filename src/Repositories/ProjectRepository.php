<?php
declare(strict_types=1);

namespace OptimAI\Repositories;

/**
 * ProjectRepository
 * CRUD + dashboard helpers for the projects table.
 * Uses is_deleted = 'N' for soft-delete filtering.
 */
class ProjectRepository extends BaseRepository
{
    protected string $table = 'projects';

    /**
     * All non-deleted projects, newest first.
     */
    public function findActive(): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM projects WHERE is_deleted = 'N' ORDER BY created_at DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Projects with website count + latest audit score for dashboard cards.
     */
    public function getWithStats(): array
    {
        $sql = "
            SELECT 
                p.*,
                COUNT(DISTINCT w.id) AS website_count,
                (
                    SELECT a.score_overall 
                    FROM audits a 
                    JOIN websites w2 ON w2.id = a.website_id 
                    WHERE w2.project_id = p.id 
                      AND a.is_deleted = 'N'
                      AND w2.is_deleted = 'N'
                    ORDER BY a.created_at DESC 
                    LIMIT 1
                ) AS latest_score,
                (
                    SELECT a2.score_overall 
                    FROM audits a2 
                    JOIN websites w3 ON w3.id = a2.website_id 
                    WHERE w3.project_id = p.id 
                      AND a2.is_deleted = 'N'
                      AND w3.is_deleted = 'N'
                    ORDER BY a2.created_at DESC 
                    LIMIT 1 OFFSET 1
                ) AS previous_score
            FROM projects p
            LEFT JOIN websites w ON w.project_id = p.id AND w.is_deleted = 'N'
            WHERE p.is_deleted = 'N'
            GROUP BY p.id
            ORDER BY p.created_at DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Archive (soft-delete) a project.
     */
    public function archive(int $id): bool
    {
        return $this->update($id, ['is_deleted' => 'Y']);
    }
}
