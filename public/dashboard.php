<?php
// Dashboard

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/autoload.php';

use OptimAI\Repositories\AuditRepository;
use OptimAI\Repositories\ProjectRepository;
use OptimAI\Services\TrendEngine;

$auditRepo   = new AuditRepository();
$projectRepo = new ProjectRepository();
$trendEngine = new TrendEngine();

// KPI data
$kpis = $auditRepo->getDashboardStats();
$recentAudits = $auditRepo->getRecent(10);
$projects = $projectRepo->getWithStats();

// Severity distribution for donut chart
$severityDist = $trendEngine->getIssueSeverityDistribution();

// Get trend data for the first website that has audits
$trendData = [];
if (!empty($recentAudits)) {
    $firstWebsiteId = $recentAudits[0]['website_id'] ?? null;
    if ($firstWebsiteId) {
        $trendData = $trendEngine->getMultiSeriesHistory((int)$firstWebsiteId, 90);
    }
}

// AI Visibility for dashboard
$aiVisData = [];
$kgEntities = [];

$pageTitle = 'Dashboard';
$breadcrumbs = [['label' => 'Dashboard', 'url' => 'dashboard.php']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptimAI — Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body>
<div class="v2-layout">
    <?php include __DIR__ . '/includes/_sidebar.php'; ?>
    <div class="v2-main">
        <?php include __DIR__ . '/includes/_header.php'; ?>
        <div class="v2-content">

            <!-- Page Title -->
            <div class="d-flex align-items-center justify-content-between mb-4">
                <h1 style="margin: 0;">Dashboard</h1>
                <a href="projects.php" class="btn-primary-v2">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    New Project
                </a>
            </div>

            <!-- Last Website Audited Section (Dashboard Refinement) -->
            <?php if (!empty($recentAudits)): ?>
                <?php $lastAudit = $recentAudits[0]; ?>
                <div class="mb-4">
                    <div style="font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 6px;">Last Website Audited</div>
                    <h2 style="margin: 0 0 16px; font-size: 1.4rem; font-weight: 500; font-family: var(--font-display);">
                        <a href="audit-view.php?id=<?= $lastAudit['id'] ?>" style="color: var(--ink); text-decoration: none; border-bottom: 1.5px dashed var(--muted);">
                            <?= htmlspecialchars($lastAudit['domain']) ?>
                        </a>
                    </h2>
                    
                    <div class="row g-3">
                        <div class="col-12 col-md">
                            <div class="kpi-card" style="border-left: 4px solid var(--primary); background: var(--surface-soft);">
                                <div class="kpi-label">Overall Score</div>
                                <div class="kpi-value" style="color: var(--primary);"><?= (int)($lastAudit['score_overall'] ?? 0) ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-md">
                            <div class="kpi-card">
                                <div class="kpi-label">SEO</div>
                                <div class="kpi-value"><?= (int)($lastAudit['score_seo'] ?? 0) ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-md">
                            <div class="kpi-card">
                                <div class="kpi-label">GEO</div>
                                <div class="kpi-value"><?= (int)($lastAudit['score_geo'] ?? 0) ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-md">
                            <div class="kpi-card">
                                <div class="kpi-label">Security</div>
                                <div class="kpi-value"><?= (int)($lastAudit['score_security'] ?? 0) ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-md">
                            <div class="kpi-card">
                                <div class="kpi-label">Accessibility</div>
                                <div class="kpi-value"><?= (int)($lastAudit['score_access'] ?? 0) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Row 2: Charts -->
            <div class="row g-3 mb-4">
                <div class="col-lg-8">
                    <div class="v2-card">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h3 style="margin: 0; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Score Trend</h3>
                            <span class="text-faint" style="font-size: 0.75rem;">Last 90 days</span>
                        </div>
                        <div class="chart-container" style="height: 280px;">
                            <canvas id="trendChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="v2-card" style="height: 100%;">
                        <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Issues by Severity</h3>
                        <div class="chart-container" style="height: 220px; display: flex; align-items: center; justify-content: center;">
                            <canvas id="severityChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>





        <!-- Pass data to JS for charts -->
        <script>
            window.CHART_DATA = {
                trend: <?= json_encode($trendData) ?>,
                severity: <?= json_encode($severityDist) ?>
            };
        </script>

<?php include __DIR__ . '/includes/_footer.php'; ?>
