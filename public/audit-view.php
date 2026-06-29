<?php
// Audit View — Deep-dive single audit with scores,
// issues, recommendations, and comparison mode.

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/autoload.php';

use OptimAI\Repositories\AuditRepository;
use OptimAI\Services\AIVisibilityService;

$auditId = (int)($_GET['id'] ?? 0);
if (!$auditId) { header('Location: audits.php'); exit; }

$auditRepo = new AuditRepository();
$audit = $auditRepo->getFullAudit($auditId);
if (!$audit) { header('Location: audits.php'); exit; }

$aiVisService = new AIVisibilityService();
$aiVis = $aiVisService->getLatest((int)$audit['website_id']);

// Get other audits for this website (for comparison picker)
$auditList = $auditRepo->getAuditList((int)$audit['website_id']);

// Group issues by category
$issuesByCategory = ['seo' => [], 'geo' => [], 'security' => [], 'accessibility' => [], 'best_practices' => []];
foreach ($audit['issues'] ?? [] as $issue) {
    $cat = $issue['category'] ?? 'seo';
    $issuesByCategory[$cat][] = $issue;
}

// Count failing issues per category
$failCounts = [];
foreach ($issuesByCategory as $cat => $issues) {
    $failCounts[$cat] = count(array_filter($issues, fn($i) => $i['status'] === 'fail'));
}

$scores = [
    'overall'    => ['score' => $audit['score_overall'], 'label' => 'Overall'],
    'seo'        => ['score' => $audit['score_seo'],     'label' => 'SEO',     'color' => 'var(--clr-seo)'],
    'geo'        => ['score' => $audit['score_geo'],     'label' => 'GEO',     'color' => 'var(--clr-geo)'],
    'security'   => ['score' => $audit['score_security'],'label' => 'Security','color' => 'var(--clr-sec)'],
    'access'     => ['score' => $audit['score_access'],  'label' => 'Access',  'color' => 'var(--clr-acc)'],
    'bp'         => ['score' => $audit['score_bp'],      'label' => 'Best P.', 'color' => 'var(--clr-bp)'],
];

$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard.php'],
    ['label' => 'Audits', 'url' => 'audits.php'],
    ['label' => htmlspecialchars($audit['url']), 'url' => '#'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptimAI — Audit #<?= $auditId ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body>
<div class="v2-layout">
    <?php include __DIR__ . '/includes/_sidebar.php'; ?>
    <div class="v2-main">
        <?php include __DIR__ . '/includes/_header.php'; ?>
        <div class="v2-content">

            <!-- Audit Header -->
            <div class="d-flex align-items-start justify-content-between mb-4 flex-wrap gap-3">
                <div>
                    <h1 style="margin: 0 0 4px; font-size: 1.6rem;"><?= htmlspecialchars($audit['url']) ?></h1>
                    <div style="font-size: 0.82rem; color: var(--muted);">
                        Audited <?= date('M j, Y \a\t g:ia', strtotime($audit['created_at'])) ?>
                        <?php if ($audit['cms']): ?>
                            · CMS: <strong><?= htmlspecialchars($audit['cms']) ?></strong>
                        <?php endif; ?>
                        <?php if ($audit['response_time_ms']): ?>
                            · <?= $audit['response_time_ms'] ?>ms
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <?php if (count($auditList) > 1): ?>
                        <select class="v2-select" id="compareSelect" style="font-size: 0.8rem;">
                            <option value="">Compare with...</option>
                            <?php foreach ($auditList as $al): ?>
                                <?php if ($al['id'] != $auditId): ?>
                                    <option value="<?= $al['id'] ?>">
                                        <?= date('M j, g:ia', strtotime($al['created_at'])) ?> — Score: <?= (int)$al['score_overall'] ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn-secondary-v2 btn-sm" onclick="App.compareAudits(<?= $auditId ?>)">Compare</button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Score Cards Row -->
            <div class="row g-3 mb-4">
                <?php foreach ($scores as $key => $s): ?>
                    <?php
                        $sv = (int)($s['score'] ?? 0);
                        $sg = $sv >= 90 ? 'a' : ($sv >= 75 ? 'b' : ($sv >= 55 ? 'c' : ($sv >= 35 ? 'd' : 'f')));
                        $isOverall = $key === 'overall';
                    ?>
                    <div class="<?= $isOverall ? 'col-12 col-md-4 col-lg-2' : 'col-6 col-md-4 col-lg-2' ?>">
                        <div class="v2-card text-center" style="padding: 20px 12px; <?= $isOverall ? 'border-color: var(--primary); border-width: 2px;' : '' ?>">
                            <div class="score-badge score-<?= $sg ?> mx-auto mb-2" style="width: <?= $isOverall ? '56px' : '44px' ?>; height: <?= $isOverall ? '56px' : '44px' ?>; font-size: <?= $isOverall ? '1.1rem' : '0.85rem' ?>;">
                                <?= $sv ?>
                            </div>
                            <div style="font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: <?= $s['color'] ?? 'var(--ink)' ?>;">
                                <?= $s['label'] ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- AI Visibility Status -->
            <?php if ($aiVis): ?>
            <div class="v2-card mb-4">
                <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">AI Crawler Access</h3>
                <div class="d-flex gap-4 flex-wrap">
                    <?php
                        $bots = [
                            'GPTBot'        => $aiVis['gptbot_allowed'],
                            'ClaudeBot'     => $aiVis['claudebot_allowed'],
                            'PerplexityBot' => $aiVis['perplexity_allowed'],
                            'Google-Ext'    => $aiVis['google_ext_allowed'],
                        ];
                    ?>
                    <?php foreach ($bots as $botName => $allowed): ?>
                        <div class="d-flex align-items-center gap-2">
                            <span style="width: 8px; height: 8px; border-radius: 50%; background: <?= $allowed ? 'var(--success)' : ($allowed === null ? 'var(--faint)' : 'var(--error)') ?>;"></span>
                            <span style="font-size: 0.82rem; font-weight: 500;"><?= $botName ?></span>
                            <span style="font-size: 0.72rem; color: var(--muted);">
                                <?= $allowed ? 'Allowed' : ($allowed === null ? 'Unknown' : 'Blocked') ?>
                            </span>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex align-items-center gap-2">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: <?= $aiVis['llms_txt_exists'] ? 'var(--success)' : 'var(--error)' ?>;"></span>
                        <span style="font-size: 0.82rem; font-weight: 500;">llms.txt</span>
                        <span style="font-size: 0.72rem; color: var(--muted);"><?= $aiVis['llms_txt_exists'] ? 'Present' : 'Missing' ?></span>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span style="font-size: 0.82rem; font-weight: 500;">Structured Data:</span>
                        <span style="font-size: 0.82rem; font-weight: 700; color: var(--primary);"><?= (int)$aiVis['structured_data_score'] ?>/100</span>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Issues by Category (Tabbed) -->
            <div class="v2-card mb-4">
                <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Issues Breakdown</h3>

                <div class="v2-tabs" role="tablist">
                    <?php
                        $catLabels = [
                            'seo' => 'SEO', 'geo' => 'GEO', 'security' => 'Security',
                            'accessibility' => 'Accessibility', 'best_practices' => 'Best Practices'
                        ];
                        $first = true;
                    ?>
                    <?php foreach ($catLabels as $catKey => $catLabel): ?>
                        <button class="v2-tab <?= $first ? 'active' : '' ?>" data-tab="tab-<?= $catKey ?>" onclick="App.switchTab(this)">
                            <?= $catLabel ?>
                            <?php if ($failCounts[$catKey] > 0): ?>
                                <span class="v2-tab-count"><?= $failCounts[$catKey] ?></span>
                            <?php endif; ?>
                        </button>
                        <?php $first = false; ?>
                    <?php endforeach; ?>
                </div>

                <?php $firstTab = true; ?>
                <?php foreach ($catLabels as $catKey => $catLabel): ?>
                    <div class="tab-panel" id="tab-<?= $catKey ?>" style="<?= $firstTab ? '' : 'display:none;' ?>">
                        <?php if (empty($issuesByCategory[$catKey])): ?>
                            <div style="padding: 30px; text-align: center; color: var(--muted); font-size: 0.85rem;">
                                No checks recorded for <?= $catLabel ?>.
                            </div>
                        <?php else: ?>
                            <?php foreach ($issuesByCategory[$catKey] as $issue): ?>
                                <div class="issue-card-v2">
                                    <span class="issue-dot <?= $issue['status'] ?>"></span>
                                    <div class="issue-body">
                                        <div class="issue-name">
                                            <?= htmlspecialchars($issue['title']) ?>
                                            <?php if ($issue['status'] === 'fail'): ?>
                                                <span class="sev-tag sev-tag-<?= $issue['severity'] ?>" style="margin-left: 8px;"><?= $issue['severity'] ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($issue['detail']): ?>
                                            <div class="issue-detail"><?= htmlspecialchars($issue['detail']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="issue-impact" style="color: <?= $issue['status'] === 'pass' ? 'var(--success)' : 'var(--error)' ?>;">
                                        <?= $issue['status'] === 'pass' ? '✓' : '-' . $issue['deduction'] ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php $firstTab = false; ?>
                <?php endforeach; ?>
            </div>

            <!-- Recommendations -->
            <div class="mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h3 style="margin: 0; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">
                        Recommendations
                        <?php if (!empty($audit['recommendations'])): ?>
                            <span style="font-size: 0.8rem; color: var(--muted); font-weight: 400;">(<?= count($audit['recommendations']) ?>)</span>
                        <?php endif; ?>
                    </h3>
                </div>

                <?php if (empty($audit['recommendations'])): ?>
                    <div class="v2-card">
                        <div style="padding: 30px; text-align: center; color: var(--muted); font-size: 0.85rem;">
                            No recommendations for this audit. Nice work!
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($audit['recommendations'] as $rec): ?>
                        <?php $isResolved = ($rec['resolution_status'] ?? 'pending') === 'resolved'; ?>
                        <div class="rec-card <?= $isResolved ? 'resolved' : '' ?>" id="rec-<?= $rec['id'] ?>">
                            <div class="d-flex align-items-start justify-content-between mb-1">
                                <div class="rec-title"><?= htmlspecialchars($rec['title']) ?></div>
                                <button class="btn-ghost btn-sm" onclick="App.toggleRecommendation(<?= $rec['id'] ?>, this)" title="<?= $isResolved ? 'Mark as pending' : 'Mark as resolved' ?>">
                                    <?php if ($isResolved): ?>
                                        <span class="status-tag status-resolved">✓ Resolved</span>
                                    <?php else: ?>
                                        <span class="status-tag status-pending">○ Pending</span>
                                    <?php endif; ?>
                                </button>
                            </div>

                            <div class="rec-desc"><?= htmlspecialchars($rec['description']) ?></div>

                            <?php if ($rec['suggested_fix']): ?>
                                <div class="rec-fix">
                                    <strong style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary);">Suggested Fix</strong><br>
                                    <?= htmlspecialchars($rec['suggested_fix']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="rec-meta">
                                <span class="priority-tag priority-<?= $rec['priority'] ?>"><?= str_replace('_', ' ', $rec['priority']) ?></span>
                                <span style="color: var(--muted);"><?= $rec['category'] ?></span>
                                <?php if ($rec['estimated_score_increase'] > 0): ?>
                                    <span class="rec-score-gain">↑ +<?= $rec['estimated_score_increase'] ?> pts</span>
                                <?php endif; ?>
                                <span style="color: var(--muted);">Effort: <?= $rec['effort'] ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Comparison Panel (hidden by default, shown via JS) -->
            <div class="v2-card mb-4" id="comparisonPanel" style="display: none;">
                <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Comparison Results</h3>
                <div id="comparisonContent">
                    <!-- Populated by JS -->
                </div>
            </div>

<?php include __DIR__ . '/includes/_footer.php'; ?>
