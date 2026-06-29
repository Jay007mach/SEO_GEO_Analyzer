<?php
// Settings — App configuration

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/autoload.php';

use OptimAI\Services\SearchConsoleService;
use OptimAI\Services\AnalyticsService;

$db = getDB();
$scService = new SearchConsoleService();
$gaService = new AnalyticsService();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updates = $_POST['settings'] ?? [];
    $stmt = $db->prepare("UPDATE settings SET value = ? WHERE key_name = ?");
    foreach ($updates as $key => $value) {
        $stmt->execute([trim($value), $key]);
    }
    $saved = true;
}

// Load current settings
$stmt = $db->query("SELECT key_name, value FROM settings");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['key_name']] = $row['value'];
}

$scConnected = $scService->isConnected();
$gaConnected = $gaService->isConnected();

$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard.php'],
    ['label' => 'Settings', 'url' => 'settings.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptimAI — Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body>
<div class="v2-layout">
    <?php include __DIR__ . '/includes/_sidebar.php'; ?>
    <div class="v2-main">
        <?php include __DIR__ . '/includes/_header.php'; ?>
        <div class="v2-content">

            <h1 style="margin: 0 0 24px;">Settings</h1>

            <?php if (!empty($saved)): ?>
                <div style="background: var(--sev-pass-bg); color: var(--sev-pass); padding: 12px 16px; border-radius: var(--r-md); margin-bottom: 20px; font-size: 0.85rem; font-weight: 600;">
                    ✓ Settings saved successfully.
                </div>
            <?php endif; ?>

            <form method="POST">
                <!-- General -->
                <div class="v2-card mb-4">
                    <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">General</h3>

                    <div class="mb-3">
                        <label class="v2-label" for="siteName">Site Name</label>
                        <input type="text" class="v2-input" name="settings[site_name]" id="siteName"
                               value="<?= htmlspecialchars($settings['site_name'] ?? 'OptimAI') ?>"
                               style="max-width: 400px;">
                    </div>

                    <div class="mb-3">
                        <label class="v2-label" for="theme">Theme</label>
                        <select name="settings[theme]" id="theme" class="v2-select" style="max-width: 200px;">
                            <option value="light" <?= ($settings['theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option>
                            <option value="dark" <?= ($settings['theme'] ?? '') === 'dark' ? 'selected' : '' ?>>Dark (coming soon)</option>
                        </select>
                    </div>
                </div>

                <!-- Search Console -->
                <div class="v2-card mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h3 style="margin: 0; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Google Search Console</h3>
                        <?php if ($scConnected): ?>
                            <span class="status-tag status-resolved">● Connected</span>
                        <?php else: ?>
                            <span class="status-tag status-pending">● Not Connected</span>
                        <?php endif; ?>
                    </div>

                    <p style="font-size: 0.85rem; color: var(--muted); margin-bottom: 16px;">
                        Connect your Google Search Console to track search performance metrics like clicks, impressions, and position data.
                    </p>

                    <?php if (!$scConnected): ?>
                        <button type="button" class="btn-secondary-v2" disabled>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                            Connect Google Search Console (Coming Soon)
                        </button>
                    <?php else: ?>
                        <span style="font-size: 0.85rem; color: var(--success);">✓ Connected and syncing data.</span>
                    <?php endif; ?>
                </div>

                <!-- Analytics -->
                <div class="v2-card mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h3 style="margin: 0; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Analytics</h3>
                        <?php if ($gaConnected): ?>
                            <span class="status-tag status-resolved">● Connected</span>
                        <?php else: ?>
                            <span class="status-tag status-pending">● Not Connected</span>
                        <?php endif; ?>
                    </div>

                    <p style="font-size: 0.85rem; color: var(--muted); margin-bottom: 16px;">
                        Connect Google Analytics, Plausible, or Matomo to see traffic and engagement metrics alongside your SEO/GEO scores.
                    </p>

                    <div class="mb-3">
                        <label class="v2-label">Analytics Provider</label>
                        <select name="settings[analytics_provider]" class="v2-select" style="max-width: 250px;">
                            <option value="google_analytics" <?= ($settings['analytics_provider'] ?? '') === 'google_analytics' ? 'selected' : '' ?>>Google Analytics</option>
                            <option value="plausible" <?= ($settings['analytics_provider'] ?? '') === 'plausible' ? 'selected' : '' ?>>Plausible</option>
                            <option value="matomo" <?= ($settings['analytics_provider'] ?? '') === 'matomo' ? 'selected' : '' ?>>Matomo</option>
                        </select>
                    </div>

                    <?php if (!$gaConnected): ?>
                        <button type="button" class="btn-secondary-v2" disabled>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                            Connect Analytics (Coming Soon)
                        </button>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary-v2">Save Settings</button>
            </form>

<?php include __DIR__ . '/includes/_footer.php'; ?>
