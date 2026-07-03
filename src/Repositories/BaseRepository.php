<?php
declare(strict_types=1);

namespace OptimAI\Repositories;

use PDO;

/**
 * BaseRepository — Abstract PDO helper.
 * All reads filter by is_deleted = 'N'.
 * delete() performs a soft-delete (UPDATE is_deleted = 'Y').
 */
class BaseRepository
{
    protected PDO $db;
    protected string $table;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Find a single record by ID (non-deleted only).
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM {$this->table} WHERE id = ? AND is_deleted = 'N' LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Insert a row and return the new ID.
     */
    public function insert(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $stmt = $this->db->prepare(
            "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})"
        );
        $stmt->execute(array_values($data));
        return (int) $this->db->lastInsertId();
    }

    /**
     * Update a row by ID.
     */
    public function update(int $id, array $data): bool
    {
        $sets = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));

        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET {$sets} WHERE id = ?"
        );
        $values = array_values($data);
        $values[] = $id;
        return $stmt->execute($values);
    }

    /**
     * Soft-delete a row by ID (sets is_deleted = 'Y').
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET is_deleted = 'Y' WHERE id = ?"
        );
        return $stmt->execute([$id]);
    }

    /**
     * Count non-deleted rows matching optional WHERE clause.
     */
    public function count(string $where = '1=1', array $params = []): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM {$this->table} WHERE is_deleted = 'N' AND ({$where})"
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
