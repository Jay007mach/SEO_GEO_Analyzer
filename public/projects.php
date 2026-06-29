<?php
// Projects — List + Create/Edit projects

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/autoload.php';

use OptimAI\Repositories\ProjectRepository;

$projectRepo = new ProjectRepository();
$projects = $projectRepo->getWithStats();

$pageTitle = 'Projects';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard.php'],
    ['label' => 'Projects', 'url' => 'projects.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptimAI — Projects</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body>
<div class="v2-layout">
    <?php include __DIR__ . '/includes/_sidebar.php'; ?>
    <div class="v2-main">
        <?php include __DIR__ . '/includes/_header.php'; ?>
        <div class="v2-content">

            <div class="d-flex align-items-center justify-content-between mb-4">
                <h1 style="margin: 0;">Projects</h1>
                <button class="btn-primary-v2" onclick="App.openProjectModal()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    New Project
                </button>
            </div>

            <?php if (empty($projects)): ?>
                <div class="v2-card">
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                        <h3>No projects yet</h3>
                        <p>Projects group your websites together. Create one to start tracking audits.</p>
                        <button class="btn-primary-v2" onclick="App.openProjectModal()">Create Your First Project</button>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($projects as $project): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="v2-card">
                                <div class="d-flex align-items-start justify-content-between mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="project-dot" style="background: <?= htmlspecialchars($project['color']) ?>;"></span>
                                        <a href="project-view.php?id=<?= $project['id'] ?>" style="color: var(--ink); text-decoration: none; font-weight: 600;">
                                            <?= htmlspecialchars($project['name']) ?>
                                        </a>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn-ghost btn-sm" data-bs-toggle="dropdown" aria-label="Project actions">⋯</button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="#" onclick="App.openProjectModal(<?= $project['id'] ?>, '<?= htmlspecialchars(addslashes($project['name'])) ?>', '<?= htmlspecialchars($project['description'] ?? '') ?>', '<?= htmlspecialchars($project['color']) ?>')">Edit</a></li>
                                            <li><a class="dropdown-item text-danger" href="#" onclick="App.archiveProject(<?= $project['id'] ?>)">Archive</a></li>
                                        </ul>
                                    </div>
                                </div>

                                <?php if ($project['description']): ?>
                                    <p style="font-size: 0.82rem; color: var(--muted); margin-bottom: 12px;">
                                        <?= htmlspecialchars(substr($project['description'], 0, 100)) ?>
                                    </p>
                                <?php endif; ?>

                                <div class="d-flex align-items-center justify-content-between">
                                    <span style="font-size: 0.8rem; color: var(--muted);">
                                        <?= (int)$project['website_count'] ?> website<?= $project['website_count'] != 1 ? 's' : '' ?>
                                    </span>

                                    <?php if ($project['latest_score'] !== null): ?>
                                        <?php
                                            $s = (int)$project['latest_score'];
                                            $g = $s >= 90 ? 'a' : ($s >= 75 ? 'b' : ($s >= 55 ? 'c' : ($s >= 35 ? 'd' : 'f')));
                                        ?>
                                        <span class="score-badge score-<?= $g ?>" style="width: 36px; height: 36px; font-size: 0.75rem;"><?= $s ?></span>
                                    <?php else: ?>
                                        <span style="font-size: 0.75rem; color: var(--faint);">—</span>
                                    <?php endif; ?>
                                </div>

                                <div style="margin-top: 12px; border-top: 1px solid var(--hairline); padding-top: 12px;">
                                    <a href="project-view.php?id=<?= $project['id'] ?>" class="btn-ghost btn-sm" style="padding-left: 0;">
                                        Open project →
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

<!-- Create/Edit Project Modal -->
<div class="v2-modal-overlay" id="projectModal">
    <div class="v2-modal">
        <h3 id="projectModalTitle">New Project</h3>
        <form id="projectForm" onsubmit="return App.saveProject(event)">
            <input type="hidden" id="projectId" value="">

            <div class="mb-3">
                <label class="v2-label" for="projectName">Project Name</label>
                <input type="text" class="v2-input" id="projectName" required placeholder="e.g. Client Website Redesign">
            </div>

            <div class="mb-3">
                <label class="v2-label" for="projectDesc">Description (optional)</label>
                <input type="text" class="v2-input" id="projectDesc" placeholder="Brief description">
            </div>

            <div class="mb-3">
                <label class="v2-label">Color</label>
                <div class="color-picker-wrap" id="colorPicker">
                    <div class="color-option selected" style="background: #cc785c;" data-color="#cc785c"></div>
                    <div class="color-option" style="background: #5db8a6;" data-color="#5db8a6"></div>
                    <div class="color-option" style="background: #e8a55a;" data-color="#e8a55a"></div>
                    <div class="color-option" style="background: #5d8fb8;" data-color="#5d8fb8"></div>
                    <div class="color-option" style="background: #8B7355;" data-color="#8B7355"></div>
                    <div class="color-option" style="background: #5B8C5A;" data-color="#5B8C5A"></div>
                    <div class="color-option" style="background: #C4553A;" data-color="#C4553A"></div>
                    <div class="color-option" style="background: #9A7B4F;" data-color="#9A7B4F"></div>
                </div>
                <input type="hidden" id="projectColor" value="#cc785c">
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-secondary-v2" onclick="App.closeModal('projectModal')">Cancel</button>
                <button type="submit" class="btn-primary-v2">Save Project</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/_footer.php'; ?>
