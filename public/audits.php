<?php
// Audits — Filterable audit history list with DataTables

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/autoload.php';

use OptimAI\Repositories\AuditRepository;
use OptimAI\Repositories\ProjectRepository;
use OptimAI\Repositories\WebsiteRepository;

$auditRepo   = new AuditRepository();
$projectRepo = new ProjectRepository();

// Filters
$filters = [];
if (!empty($_GET['project_id'])) $filters['project_id'] = (int)$_GET['project_id'];
if (!empty($_GET['website_id'])) $filters['website_id'] = (int)$_GET['website_id'];
if (!empty($_GET['date_from']))  $filters['date_from'] = $_GET['date_from'];
if (!empty($_GET['date_to']))    $filters['date_to'] = $_GET['date_to'];

$audits = $auditRepo->filterAudits($filters, 50);
$projects = $projectRepo->findActive();

$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard.php'],
    ['label' => 'Audits', 'url' => 'audits.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptimAI — Audit History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
</head>
<body>
<div class="v2-layout">
    <?php include __DIR__ . '/includes/_sidebar.php'; ?>
    <div class="v2-main">
        <?php include __DIR__ . '/includes/_header.php'; ?>
        <div class="v2-content">

            <h1 style="margin: 0 0 24px;">Audit History</h1>

            <!-- Filters -->
            <div class="v2-card mb-4" style="padding: 16px 20px;">
                <form method="GET" class="d-flex align-items-end gap-3 flex-wrap">
                    <div>
                        <label class="v2-label">Project</label>
                        <select name="project_id" class="v2-select">
                            <option value="">All Projects</option>
                            <?php foreach ($projects as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= ($filters['project_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="v2-label">From</label>
                        <input type="date" name="date_from" class="v2-input" style="width: 160px;" value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="v2-label">To</label>
                        <input type="date" name="date_to" class="v2-input" style="width: 160px;" value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
                    </div>
                    <button type="submit" class="btn-primary-v2 btn-sm">Filter</button>
                    <?php if (!empty($filters)): ?>
                        <a href="audits.php" class="btn-ghost btn-sm">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Results -->
            <div class="v2-card">
                <?php if (empty($audits)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <h3>No audits found</h3>
                        <p>Run an audit from a project page, or adjust your filters.</p>
                    </div>
                <?php else: ?>
                    <table id="auditHistoryTable" class="table v2-table dataTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Project</th>
                                <th>Website</th>
                                <th>Score</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($audits as $i => $audit): ?>
                                <?php
                                    $s = (int)($audit['score_overall'] ?? 0);
                                    $g = $s >= 90 ? 'a' : ($s >= 75 ? 'b' : ($s >= 55 ? 'c' : ($s >= 35 ? 'd' : 'f')));
                                ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td>
                                        <span class="project-dot" style="background: <?= htmlspecialchars($audit['project_color'] ?? '#cc785c') ?>;"></span>
                                        <?= htmlspecialchars($audit['project_name'] ?? '') ?>
                                    </td>
                                    <td><strong style="color: var(--ink);"><?= htmlspecialchars($audit['domain'] ?? '') ?></strong></td>
                                    <td data-order="<?= $s ?>">
                                        <span class="score-badge score-<?= $g ?>" style="width: 36px; height: 36px; font-size: 0.75rem;"><?= $s ?></span>
                                    </td>
                                    <td data-order="<?= strtotime($audit['created_at']) ?>">
                                        <?= date('M j, Y g:ia', strtotime($audit['created_at'])) ?>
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

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('#auditHistoryTable').DataTable({
        order: [[4, 'desc']],
        pageLength: 25,
        columnDefs: [{ orderable: false, targets: -1 }]
    });
});
</script>

<?php include __DIR__ . '/includes/_footer.php'; ?>
