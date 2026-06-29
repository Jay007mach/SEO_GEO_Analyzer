<?php
declare(strict_types=1);

namespace OptimAI\Services;

use PDO;

/**
 * KnowledgeGraphService
 * Extracts entities from audit data and monitors their presence across AI platforms.
 */
class KnowledgeGraphService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Extract and store entities from audit data.
     * Pulls from schema types, page title, description.
     */
    public function recordEntities(int $websiteId, array $auditData): void
    {
        $pageSummary = $auditData['page_summary'] ?? [];
        $schemaTypes = $pageSummary['schema_types'] ?? [];

        $title = $pageSummary['title'] ?? '';
        if ($title) {
            $parts = preg_split('/\s*[—|:\-]\s*/', $title);
            $entityName = trim($parts[0] ?? $title);

            if (strlen($entityName) > 2 && strlen($entityName) < 200) {
                $this->upsertEntity($websiteId, $entityName, 'brand', $pageSummary['description'] ?? null);
            }
        }

        foreach ($schemaTypes as $type) {
            if (in_array($type, ['Organization', 'LocalBusiness', 'Corporation', 'Person'], true)) {
                $this->upsertEntity($websiteId, $title ?: 'Unknown', strtolower($type), null);
            }
        }
    }

    /**
     * Insert or update an entity.
     */
    private function upsertEntity(int $websiteId, string $name, string $type, ?string $description): void
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM knowledge_graph WHERE website_id = ? AND entity_name = ? LIMIT 1"
        );
        $stmt->execute([$websiteId, $name]);

        if ($stmt->fetch()) {
            $this->db->prepare(
                "UPDATE knowledge_graph SET last_checked = NOW(), entity_type = COALESCE(?, entity_type) WHERE website_id = ? AND entity_name = ?"
            )->execute([$type, $websiteId, $name]);
        } else {
            $this->db->prepare(
                "INSERT INTO knowledge_graph (website_id, entity_name, entity_type, description, last_checked, created_at) VALUES (?, ?, ?, ?, NOW(), NOW())"
            )->execute([$websiteId, $name, $type, $description]);
        }
    }

    /**
     * Get all known entities for a website.
     */
    public function getEntities(int $websiteId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM knowledge_graph WHERE website_id = ? ORDER BY created_at DESC"
        );
        $stmt->execute([$websiteId]);
        return $stmt->fetchAll();
    }

    /**
     * Get entity mention history across platforms.
     */
    public function getMonitorHistory(int $websiteId, int $limit = 50): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM entity_monitor
            WHERE website_id = ?
            ORDER BY checked_at DESC
            LIMIT ?
        ");
        $stmt->execute([$websiteId, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Record an entity monitoring check.
     */
    public function recordMonitorCheck(int $websiteId, string $entityName, string $platform, int $mentions, string $sentiment = 'neutral', ?array $snapshot = null): void
    {
        $this->db->prepare("
            INSERT INTO entity_monitor
            (website_id, entity_name, platform, mentions_count, sentiment, snapshot_data, checked_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ")->execute([
            $websiteId,
            $entityName,
            $platform,
            $mentions,
            $sentiment,
            $snapshot ? json_encode($snapshot) : null,
        ]);
    }
}
