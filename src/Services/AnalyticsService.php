<?php
declare(strict_types=1);

namespace OptimAI\Services;

use PDO;

/**
 * AnalyticsService (Stub)
 * Placeholder for Google Analytics / Plausible / Matomo.
 */
class AnalyticsService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Check if analytics is connected.
     */
    public function isConnected(): bool
    {
        $stmt = $this->db->prepare("SELECT value FROM settings WHERE key_name = 'analytics_token'");
        $stmt->execute();
        $token = $stmt->fetchColumn();
        return !empty($token);
    }

    /**
     * Get provider name (google_analytics, plausible, matomo).
     */
    public function getProvider(): string
    {
        $stmt = $this->db->prepare("SELECT value FROM settings WHERE key_name = 'analytics_provider'");
        $stmt->execute();
        return $stmt->fetchColumn() ?: 'google_analytics';
    }

    /**
     * Get metrics for a website.
     */
    public function getMetrics(int $websiteId, int $days = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT date, sessions, users, pageviews, bounce_rate, avg_session_s
            FROM analytics_metrics
            WHERE website_id = ?
              AND date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            ORDER BY date ASC
        ");
        $stmt->execute([$websiteId, $days]);
        return $stmt->fetchAll();
    }

    /**
     * Get summary metrics.
     */
    public function getSummary(int $websiteId, int $days = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                SUM(sessions) AS total_sessions,
                SUM(users) AS total_users,
                SUM(pageviews) AS total_pageviews,
                AVG(bounce_rate) AS avg_bounce_rate,
                AVG(avg_session_s) AS avg_session_duration
            FROM analytics_metrics
            WHERE website_id = ?
              AND date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ");
        $stmt->execute([$websiteId, $days]);
        return $stmt->fetch() ?: [];
    }

    /**
     * Sync data from provider.
     */
    public function sync(int $websiteId): array
    {
        return [
            'status' => 'not_connected',
            'message' => 'Analytics integration not yet configured. Connect via Settings.',
        ];
    }
}
