<?php
// Project View — Single project detail with websites

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/autoload.php';

use OptimAI\Repositories\ProjectRepository;
use OptimAI\Repositories\WebsiteRepository;
use OptimAI\Repositories\AuditRepository;

$projectId = (int)($_GET['id'] ?? 0);
if (!$projectId) { header('Location: projects.php'); exit; }

$projectRepo = new ProjectRepository();
$websiteRepo = new WebsiteRepository();
$auditRepo   = new AuditRepository();

$project = $projectRepo->findById($projectId);
if (!$project) { header('Location: projects.php'); exit; }

$websites = $websiteRepo->findByProjectWithScores($projectId);
$recentAudits = $auditRepo->findByProject($projectId, 20);

$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard.php'],
    ['label' => 'Projects', 'url' => 'projects.php'],
    ['label' => $project['name'], 'url' => '#'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptimAI — <?= htmlspecialchars($project['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body>
<div class="v2-layout">
    <?php include __DIR__ . '/includes/_sidebar.php'; ?>
    <div class="v2-main">
        <?php include __DIR__ . '/includes/_header.php'; ?>
        <div class="v2-content">

            <!-- Project Header -->
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="project-dot" style="background: <?= htmlspecialchars($project['color']) ?>; width: 14px; height: 14px;"></span>
                <h1 style="margin: 0;"><?= htmlspecialchars($project['name']) ?></h1>
            </div>

            <?php if ($project['description']): ?>
                <p style="color: var(--muted); margin-bottom: 24px;"><?= htmlspecialchars($project['description']) ?></p>
            <?php endif; ?>

            <!-- Websites Section -->
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h3 style="margin: 0; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Websites</h3>
                <button class="btn-primary-v2 btn-sm" onclick="App.openWebsiteModal(<?= $projectId ?>)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Add Website
                </button>
            </div>

            <?php if (empty($websites)): ?>
                <div class="v2-card mb-4">
                    <div class="empty-state" style="padding: 40px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        <h3>No websites added</h3>
                        <p>Add a website URL to start running audits.</p>
                        <button class="btn-primary-v2 btn-sm" onclick="App.openWebsiteModal(<?= $projectId ?>)">Add Website</button>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-3 mb-4">
                    <?php foreach ($websites as $site): ?>
                        <div class="col-md-6">
                            <div class="v2-card">
                                <div class="d-flex align-items-start justify-content-between mb-2">
                                    <div>
                                        <strong style="color: var(--ink); font-size: 0.9rem;"><?= htmlspecialchars($site['domain']) ?></strong>
                                        <div style="font-size: 0.75rem; color: var(--muted); margin-top: 2px;"><?= htmlspecialchars($site['url']) ?></div>
                                    </div>
                                    <?php if ($site['latest_score'] !== null): ?>
                                        <?php
                                            $ws = (int)$site['latest_score'];
                                            $wg = $ws >= 90 ? 'a' : ($ws >= 75 ? 'b' : ($ws >= 55 ? 'c' : ($ws >= 35 ? 'd' : 'f')));
                                        ?>
                                        <span class="score-badge score-<?= $wg ?>"><?= $ws ?></span>
                                    <?php endif; ?>
                                </div>

                                <div style="font-size: 0.78rem; color: var(--muted); margin-bottom: 12px;">
                                    <?php if ($site['cms']): ?>
                                        CMS: <?= htmlspecialchars($site['cms']) ?> ·
                                    <?php endif; ?>
                                    <?= (int)$site['audit_count'] ?> audit<?= $site['audit_count'] != 1 ? 's' : '' ?>
                                    <?php if ($site['last_audit_at']): ?>
                                        · Last: <?= date('M j', strtotime($site['last_audit_at'])) ?>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex gap-2">
                                    <button class="btn-primary-v2 btn-sm" onclick="App.runAudit(<?= $site['id'] ?>, <?= $projectId ?>)" id="auditBtn-<?= $site['id'] ?>">
                                        Run Audit
                                    </button>
                                    <button class="btn-secondary-v2 btn-sm" onclick="App.deleteWebsite(<?= $site['id'] ?>, <?= $projectId ?>)">
                                        Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Recent Audits for this Project -->
            <?php if (!empty($recentAudits)): ?>
                <div class="v2-card">
                    <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Recent Audits</h3>
                    <table class="v2-table">
                        <thead>
                            <tr>
                                <th>Website</th>
                                <th>Score</th>
                                <th>Issues</th>
                                <th>Date</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAudits as $audit): ?>
                                <?php
                                    $as = (int)($audit['score_overall'] ?? 0);
                                    $ag = $as >= 90 ? 'a' : ($as >= 75 ? 'b' : ($as >= 55 ? 'c' : ($as >= 35 ? 'd' : 'f')));
                                ?>
                                <tr>
                                    <td><strong style="color: var(--ink);"><?= htmlspecialchars($audit['domain'] ?? '') ?></strong></td>
                                    <td><span class="score-badge score-<?= $ag ?>" style="width: 36px; height: 36px; font-size: 0.75rem;"><?= $as ?></span></td>
                                    <td style="font-size: 0.82rem;"><?= $audit['total_issues'] ?> issues</td>
                                    <td style="color: var(--muted); font-size: 0.8rem;"><?= date('M j, g:ia', strtotime($audit['created_at'])) ?></td>
                                    <td><a href="audit-view.php?id=<?= $audit['id'] ?>" class="btn-ghost btn-sm">View →</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

<!-- Add Website Modal -->
<div class="v2-modal-overlay" id="websiteModal">
    <div class="v2-modal">
        <h3>Add Website</h3>
        <form id="websiteForm" onsubmit="return App.saveWebsite(event)">
            <input type="hidden" id="websiteProjectId" value="<?= $projectId ?>">
            <div class="mb-3">
                <label class="v2-label" for="websiteUrl">Website URL</label>
                <input type="url" class="v2-input" id="websiteUrl" required placeholder="https://example.com">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary-v2" onclick="App.closeModal('websiteModal')">Cancel</button>
                <button type="submit" class="btn-primary-v2">Add Website</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/_footer.php'; ?>
