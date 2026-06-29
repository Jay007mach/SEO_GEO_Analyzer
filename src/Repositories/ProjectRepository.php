<?php
declare(strict_types=1);

namespace OptimAI\Repositories;

/**
 * ProjectRepository
 * CRUD + dashboard helpers for the projects table.
 */
class ProjectRepository extends BaseRepository
{
    protected string $table = 'projects';

    /**
     * All non-archived projects, newest first.
     */
    public function findActive(): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM projects WHERE is_archived = 0 ORDER BY created_at DESC"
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
                    ORDER BY a.created_at DESC 
                    LIMIT 1
                ) AS latest_score,
                (
                    SELECT a2.score_overall 
                    FROM audits a2 
                    JOIN websites w3 ON w3.id = a2.website_id 
                    WHERE w3.project_id = p.id 
                    ORDER BY a2.created_at DESC 
                    LIMIT 1 OFFSET 1
                ) AS previous_score
            FROM projects p
            LEFT JOIN websites w ON w.project_id = p.id
            WHERE p.is_archived = 0
            GROUP BY p.id
            ORDER BY p.created_at DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Archive a project (soft delete).
     */
    public function archive(int $id): bool
    {
        return $this->update($id, ['is_archived' => 1]);
    }

    /**
     * Restore an archived project.
     */
    public function restore(int $id): bool
    {
        return $this->update($id, ['is_archived' => 0]);
    }
}
