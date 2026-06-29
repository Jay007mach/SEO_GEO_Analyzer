<?php
declare(strict_types=1);

namespace OptimAI\Services;

use PDO;

/**
 * SearchConsoleService (Stub)
 * Placeholder for Google Search Console integration.
 */
class SearchConsoleService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Check if Search Console is connected.
     */
    public function isConnected(): bool
    {
        $stmt = $this->db->prepare("SELECT value FROM settings WHERE key_name = 'search_console_token'");
        $stmt->execute();
        $token = $stmt->fetchColumn();
        return !empty($token);
    }

    /**
     * Get metrics for a website.
     */
    public function getMetrics(int $websiteId, int $days = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT date, SUM(clicks) AS clicks, SUM(impressions) AS impressions,
                   AVG(ctr) AS ctr, AVG(position) AS position
            FROM search_console_metrics
            WHERE website_id = ?
              AND date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY date
            ORDER BY date ASC
        ");
        $stmt->execute([$websiteId, $days]);
        return $stmt->fetchAll();
    }

    /**
     * Get top queries for a website.
     */
    public function getTopQueries(int $websiteId, int $days = 30, int $limit = 20): array
    {
        $stmt = $this->db->prepare("
            SELECT query, SUM(clicks) AS clicks, SUM(impressions) AS impressions,
                   AVG(ctr) AS ctr, AVG(position) AS position
            FROM search_console_metrics
            WHERE website_id = ?
              AND date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
              AND query IS NOT NULL
            GROUP BY query
            ORDER BY clicks DESC
            LIMIT ?
        ");
        $stmt->execute([$websiteId, $days, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Sync data from Google Search Console.
     */
    public function sync(int $websiteId): array
    {
        return [
            'status' => 'not_connected',
            'message' => 'Google Search Console integration not yet configured. Connect via Settings.',
        ];
    }

    /**
     * Store OAuth tokens after consent flow.
     */
    public function saveTokens(string $accessToken, string $refreshToken): void
    {
        $db = $this->db;
        $db->prepare("UPDATE settings SET value = ? WHERE key_name = 'search_console_token'")->execute([$accessToken]);
        $db->prepare("UPDATE settings SET value = ? WHERE key_name = 'search_console_refresh_token'")->execute([$refreshToken]);
    }
}
