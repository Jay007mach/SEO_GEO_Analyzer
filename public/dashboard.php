<?php
// Dashboard — Project hub, KPIs, charts, recent audits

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

            <!-- Row 1: KPI Cards -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="kpi-card">
                        <div class="kpi-label">Total Audits</div>
                        <div class="kpi-value"><?= $kpis['total_audits'] ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="kpi-card">
                        <div class="kpi-label">Avg Score</div>
                        <div class="kpi-value"><?= $kpis['avg_score'] ?: '—' ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="kpi-card">
                        <div class="kpi-label">Critical Issues</div>
                        <div class="kpi-value" style="color: <?= $kpis['critical_issues'] > 0 ? 'var(--error)' : 'var(--success)' ?>">
                            <?= $kpis['critical_issues'] ?>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="kpi-card">
                        <div class="kpi-label">Recommendations</div>
                        <div class="kpi-value"><?= $kpis['resolved_recs'] ?><span style="font-size: 1rem; color: var(--muted);">/ <?= $kpis['total_recs'] ?></span></div>
                        <div style="font-size: 0.7rem; color: var(--muted); margin-top: 4px;">resolved</div>
                    </div>
                </div>
            </div>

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

            <!-- Row 3: Recent Audits -->
            <div class="v2-card mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h3 style="margin: 0; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Recent Audits</h3>
                    <a href="audits.php" class="btn-ghost btn-sm">View All →</a>
                </div>

                <?php if (empty($recentAudits)): ?>
                    <div class="empty-state" style="padding: 40px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <h3>No audits yet</h3>
                        <p>Create a project, add a website, and run your first audit.</p>
                        <a href="projects.php" class="btn-primary-v2 btn-sm">Create Project</a>
                    </div>
                <?php else: ?>
                    <table class="v2-table">
                        <thead>
                            <tr>
                                <th>Website</th>
                                <th>Project</th>
                                <th>Score</th>
                                <th>Issues</th>
                                <th>Date</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAudits as $audit): ?>
                                <?php
                                    $score = (int)($audit['score_overall'] ?? 0);
                                    $grade = $score >= 90 ? 'a' : ($score >= 75 ? 'b' : ($score >= 55 ? 'c' : ($score >= 35 ? 'd' : 'f')));
                                ?>
                                <tr>
                                    <td>
                                        <strong style="color: var(--ink);"><?= htmlspecialchars($audit['domain'] ?? '') ?></strong>
                                    </td>
                                    <td>
                                        <span class="project-dot" style="background: <?= htmlspecialchars($audit['project_color'] ?? '#cc785c') ?>;"></span>
                                        <?= htmlspecialchars($audit['project_name'] ?? '') ?>
                                    </td>
                                    <td>
                                        <span class="score-badge score-<?= $grade ?>"><?= $score ?></span>
                                    </td>
                                    <td>
                                        <?php if ($audit['critical_issues'] > 0): ?>
                                            <span class="sev-tag sev-tag-critical"><?= $audit['critical_issues'] ?> critical</span>
                                        <?php endif; ?>
                                        <span style="color: var(--muted); font-size: 0.8rem;"><?= $audit['total_issues'] ?> total</span>
                                    </td>
                                    <td style="color: var(--muted); font-size: 0.8rem;">
                                        <?= date('M j, g:ia', strtotime($audit['created_at'])) ?>
                                    </td>
                                    <td>
                                        <a href="audit-view.php?id=<?= $audit['id'] ?>" class="btn-ghost btn-sm">View →</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Row 4: Projects Grid -->
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h3 style="margin: 0; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Projects</h3>
                <a href="projects.php" class="btn-ghost btn-sm">Manage →</a>
            </div>

            <?php if (empty($projects)): ?>
                <div class="v2-card">
                    <div class="empty-state" style="padding: 40px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                        <h3>No projects yet</h3>
                        <p>Create your first project to start organizing and tracking website audits.</p>
                        <button class="btn-primary-v2 btn-sm" onclick="App.openProjectModal()">Create Project</button>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-3 mb-4">
                    <?php foreach ($projects as $project): ?>
                        <div class="col-md-6 col-lg-4">
                            <a href="project-view.php?id=<?= $project['id'] ?>" class="v2-card d-block text-decoration-none" style="cursor: pointer;">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="project-dot" style="background: <?= htmlspecialchars($project['color'] ?? '#cc785c') ?>;"></span>
                                    <strong style="color: var(--ink);"><?= htmlspecialchars($project['name']) ?></strong>
                                </div>
                                <div style="font-size: 0.8rem; color: var(--muted); margin-bottom: 12px;">
                                    <?= (int)$project['website_count'] ?> website<?= $project['website_count'] != 1 ? 's' : '' ?>
                                </div>
                                <?php if ($project['latest_score'] !== null): ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php
                                            $ps = (int)$project['latest_score'];
                                            $pg = $ps >= 90 ? 'a' : ($ps >= 75 ? 'b' : ($ps >= 55 ? 'c' : ($ps >= 35 ? 'd' : 'f')));
                                            $delta = $project['previous_score'] !== null ? round($ps - $project['previous_score'], 1) : null;
                                        ?>
                                        <span class="score-badge score-<?= $pg ?>" style="width: 36px; height: 36px; font-size: 0.75rem;"><?= $ps ?></span>
                                        <?php if ($delta !== null): ?>
                                            <span class="trend-arrow <?= $delta > 0 ? 'trend-up' : ($delta < 0 ? 'trend-down' : 'trend-flat') ?>">
                                                <?= $delta > 0 ? '↑ +' . $delta : ($delta < 0 ? '↓ ' . $delta : '→ 0') ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span style="font-size: 0.8rem; color: var(--faint);">No audits yet</span>
                                <?php endif; ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <!-- Pass data to JS for charts -->
        <script>
            window.CHART_DATA = {
                trend: <?= json_encode($trendData) ?>,
                severity: <?= json_encode($severityDist) ?>
            };
        </script>

<?php include __DIR__ . '/includes/_footer.php'; ?>
