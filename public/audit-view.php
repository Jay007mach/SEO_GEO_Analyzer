<?php
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/autoload.php';

use OptimAI\Repositories\AuditRepository;

$auditId = (int)($_GET['id'] ?? 0);
if (!$auditId) { header('Location: audits.php'); exit; }

$auditRepo = new AuditRepository();
$audit = $auditRepo->getFullAudit($auditId);
if (!$audit) { header('Location: audits.php'); exit; }

// Group issues by category
$issuesByCategory = [
    'seo'            => [],
    'geo'            => [],
    'security'       => [],
    'accessibility'  => [],
    'best_practices' => [],
];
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
    'overall'  => ['score' => $audit['score_overall'], 'label' => 'Overall'],
    'seo'      => ['score' => $audit['score_seo'],      'label' => 'SEO',      'color' => 'var(--clr-seo)'],
    'geo'      => ['score' => $audit['score_geo'],      'label' => 'GEO',      'color' => 'var(--clr-geo)'],
    'security' => ['score' => $audit['score_security'], 'label' => 'Security', 'color' => 'var(--clr-sec)'],
    'access'   => ['score' => $audit['score_access'],   'label' => 'Access',   'color' => 'var(--clr-acc)'],
    'bp'       => ['score' => $audit['score_bp'],       'label' => 'Best P.',  'color' => 'var(--clr-bp)'],
];

$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard.php'],
    ['label' => 'Audits',    'url' => 'audits.php'],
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

            <!-- Audit Header / Hero Section (Area 1) -->
            <div class="v2-card mb-4" style="padding: 24px; border-left: 4px solid var(--primary);">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 4px;">Audited Website</div>
                        <h1 style="margin: 0 0 8px; font-size: 1.6rem; word-break: break-all;">
                            <a href="<?= htmlspecialchars($audit['url']) ?>" target="_blank" style="color: var(--ink); text-decoration: none; border-bottom: 1px dashed var(--muted);">
                                <?= htmlspecialchars($audit['url']) ?>
                            </a>
                        </h1>
                        <div class="d-flex flex-wrap gap-2" style="font-size: 0.78rem;">
                            <span style="background: var(--surface-soft); padding: 3px 10px; border-radius: var(--r-pill); color: var(--muted); border: 1px solid var(--hairline);">
                                <strong>Date:</strong> <?= date('M j, Y \a\t g:ia', strtotime($audit['created_at'])) ?>
                            </span>
                            <?php if ($audit['cms']): ?>
                                <span style="background: var(--surface-soft); padding: 3px 10px; border-radius: var(--r-pill); color: var(--muted); border: 1px solid var(--hairline);">
                                    <strong>CMS:</strong> <?= htmlspecialchars($audit['cms']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($audit['response_time_ms']): ?>
                                <span style="background: var(--surface-soft); padding: 3px 10px; border-radius: var(--r-pill); color: var(--muted); border: 1px solid var(--hairline);">
                                    <strong>Speed:</strong> <?= $audit['response_time_ms'] ?>ms
                                </span>
                            <?php endif; ?>
                            <?php if ($audit['page_size_kb']): ?>
                                <span style="background: var(--surface-soft); padding: 3px 10px; border-radius: var(--r-pill); color: var(--muted); border: 1px solid var(--hairline);">
                                    <strong>Page Size:</strong> <?= $audit['page_size_kb'] ?>KB
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                        $ovVal = (int)($scores['overall']['score'] ?? 0);
                        $ovGrade = $ovVal >= 90 ? 'A' : ($ovVal >= 75 ? 'B' : ($ovVal >= 55 ? 'C' : ($ovVal >= 35 ? 'D' : 'F')));
                        $ovGradeLower = strtolower($ovGrade);
                    ?>
                    <div class="d-flex align-items-center gap-3">
                        <div class="text-md-end">
                            <div style="font-size: 0.65rem; font-weight: 700; text-transform: uppercase; color: var(--muted);">Overall Grade</div>
                            <div style="font-size: 1.8rem; font-family: var(--font-display); font-weight: 700; color: var(--ink); line-height: 1.1;">Grade <?= $ovGrade ?></div>
                        </div>
                        <div class="grade-badge grade-<?= $ovGradeLower ?>" style="width: 54px; height: 54px; font-size: 1.5rem; font-family: var(--font-display); border-radius: var(--r-lg);">
                            <?= $ovGrade ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Score Cards Row (Area 1) -->
            <div class="row g-3 mb-4">
                <?php foreach ($scores as $key => $s): ?>
                    <?php
                        $sv = (int)($s['score'] ?? 0);
                        $sg = $sv >= 90 ? 'a' : ($sv >= 75 ? 'b' : ($sv >= 55 ? 'c' : ($sv >= 35 ? 'd' : 'f')));
                        $isOverall = $key === 'overall';
                    ?>
                    <div class="col-6 col-md-4 col-lg-2">
                        <div class="v2-card text-center" style="padding: 16px 12px; <?= $isOverall ? 'border-color: var(--primary); border-width: 2px; background: var(--surface-soft);' : '' ?>">
                            <div class="score-badge score-<?= $sg ?> mx-auto mb-2"
                                 style="width: 46px; height: 46px; font-size: 0.9rem;">
                                <?= $sv ?>
                            </div>
                            <div style="font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: <?= $s['color'] ?? 'var(--ink)' ?>;">
                                <?= $s['label'] ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- AI Summary Card (Area 2) -->
            <?php
                $aiSummary = trim($audit['reserve_varchar2'] ?? '');
                if (empty($aiSummary)) {
                    try {
                        $llm = new \OptimAI\Services\LLMClient();
                        $prompt = "Write a concise, 3-5 sentence AI summary of this website audit for a non-technical user. Health score: {$audit['score_overall']}. SEO: {$audit['score_seo']}, GEO: {$audit['score_geo']}, Security: {$audit['score_security']}, Accessibility: {$audit['score_access']}. Mention the biggest problems, highest priority improvements, and expected impact. Be direct and clean.";
                        $aiSummary = $llm->generate($prompt);
                        // Save back to DB to cache it
                        $auditRepo->update($auditId, ['reserve_varchar2' => $aiSummary]);
                    } catch (\Exception $e) {
                        $aiSummary = "AI summary temporarily unavailable. Please verify your AI provider keys in the .env file or try again shortly. (" . htmlspecialchars($e->getMessage()) . ")";
                    }
                }
            ?>
            <div class="ai-summary-callout mb-4">
                <h4 style="margin: 0 0 8px; font-family: var(--font-body); font-weight: 600; font-size: 0.9rem; color: var(--primary); display: flex; align-items: center; gap: 6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    AI Executive Summary
                </h4>
                <p style="font-size: 0.85rem; line-height: 1.6; color: var(--body); margin: 0; font-style: italic;">
                    "<?= htmlspecialchars($aiSummary) ?>"
                </p>
            </div>

            <!-- Quick Actions Section (Area 3) -->
            <div class="v2-card mb-4" style="padding: 16px 20px;">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--primary);"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        <span style="font-size: 0.85rem; font-weight: 600; color: var(--ink);">Quick Actions</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn-primary-v2 quick-action-btn" onclick="App.generateFile(<?= $auditId ?>, 'robots')">
                            Generate robots.txt
                        </button>
                        <button class="btn-primary-v2 quick-action-btn" onclick="App.generateFile(<?= $auditId ?>, 'sitemap')">
                            Generate Sitemap
                        </button>
                        <button class="btn-primary-v2 quick-action-btn" onclick="App.generateFile(<?= $auditId ?>, 'schema-org')">
                            Organization Schema
                        </button>
                        <button class="btn-primary-v2 quick-action-btn" onclick="App.generateFile(<?= $auditId ?>, 'llms-txt')">
                            Generate llms.txt
                        </button>
                    </div>
                </div>
            </div>

            <!-- Issues Breakdown (Tabbed) -->
            <div class="v2-card mb-4">
                <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Issues</h3>

                <?php
                    $catLabels = [
                        'seo'            => 'SEO',
                        'geo'            => 'GEO',
                        'security'       => 'Security',
                        'accessibility'  => 'Accessibility',
                        'best_practices' => 'Best Practices',
                    ];
                    $first = true;
                ?>
                <div class="v2-tabs" role="tablist">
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
                            <!-- Empty State (Area 10) -->
                            <div style="padding: 36px 20px; text-align: center; color: var(--muted);">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-bottom: 10px; color: var(--success);"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                <div style="font-size: 0.88rem; font-weight: 600; color: var(--ink);">All Checks Passed</div>
                                <div style="font-size: 0.78rem; margin-top: 2px;">No issues or vulnerabilities detected for this category.</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($issuesByCategory[$catKey] as $issue): ?>
                                <div class="issue-card-v2">
                                    <span class="issue-dot <?= $issue['status'] ?>"></span>
                                    <div class="issue-body">
                                        <div class="issue-name" style="font-weight: 500;">
                                            <?= htmlspecialchars($issue['title']) ?>
                                            <?php if ($issue['status'] === 'fail'): ?>
                                                <span class="sev-tag sev-tag-<?= $issue['severity'] ?>" style="margin-left: 8px;"><?= $issue['severity'] ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($issue['detail']): ?>
                                            <!-- Collapsible Details (Area 4) -->
                                            <details style="margin-top: 6px;">
                                                <summary style="font-size: 0.76rem; color: var(--muted); cursor: pointer; user-select: none;">Technical Details</summary>
                                                <div style="font-size: 0.78rem; color: var(--body); margin-top: 6px; padding: 10px 12px; background: rgba(0,0,0,0.02); border-left: 3px solid var(--hairline); border-radius: var(--r-sm); word-break: break-all;">
                                                    <?= htmlspecialchars($issue['detail']) ?>
                                                </div>
                                            </details>
                                        <?php endif; ?>
                                    </div>
                                    <div class="issue-impact" style="color: <?= $issue['status'] === 'pass' ? 'var(--success)' : 'var(--error)' ?>; font-weight: 600;">
                                        <?= $issue['status'] === 'pass' ? '✓' : '-' . $issue['deduction'] ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php $firstTab = false; ?>
                <?php endforeach; ?>
            </div>

            <!-- Recommendations Section (Area 5) -->
            <div class="mb-4">
                <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">
                    Actionable Recommendations
                    <?php if (!empty($audit['recommendations'])): ?>
                        <span style="font-size: 0.8rem; color: var(--muted); font-weight: 400;">(<?= count($audit['recommendations']) ?>)</span>
                    <?php endif; ?>
                </h3>

                <?php if (empty($audit['recommendations'])): ?>
                    <!-- Empty State (Area 10) -->
                    <div class="v2-card">
                        <div style="padding: 40px 20px; text-align: center; color: var(--muted);">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom: 12px; color: var(--success);"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                            <div style="font-size: 0.88rem; font-weight: 600; color: var(--ink);">Zero Recommendations</div>
                            <div style="font-size: 0.78rem; margin-top: 2px;">Your website follows all target standards perfectly!</div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($audit['recommendations'] as $rec): ?>
                            <?php $isResolved = ($rec['resolution_status'] ?? 'pending') === 'resolved'; ?>
                            <div class="rec-card <?= $isResolved ? 'resolved' : '' ?>" id="rec-<?= $rec['id'] ?>" style="padding: 20px; border-radius: var(--r-lg);">
                                <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3 mb-2">
                                    <div>
                                        <div class="rec-title" style="font-size: 0.95rem; font-weight: 600; color: var(--ink);"><?= htmlspecialchars($rec['title']) ?></div>
                                        
                                        <!-- Badges row -->
                                        <div class="d-flex flex-wrap gap-2 mt-2" style="font-size: 0.75rem;">
                                            <span class="priority-tag priority-<?= $rec['priority'] ?>" style="padding: 2px 8px; border-radius: var(--r-sm);">
                                                <?= ucfirst(str_replace('_', ' ', $rec['priority'])) ?> Priority
                                            </span>
                                            <span style="background: var(--surface-soft); border: 1px solid var(--hairline); padding: 1px 8px; border-radius: var(--r-sm); color: var(--muted);">
                                                Category: <strong><?= strtoupper($rec['category']) ?></strong>
                                            </span>
                                            <?php if ($rec['estimated_score_increase'] > 0): ?>
                                                <span style="background: rgba(93,184,114,0.1); border: 1px solid rgba(93,184,114,0.2); padding: 1px 8px; border-radius: var(--r-sm); color: var(--success); font-weight: 600;">
                                                    Expected Impact: +<?= $rec['estimated_score_increase'] ?> pts
                                                </span>
                                            <?php endif; ?>
                                            <span style="background: var(--surface-soft); border: 1px solid var(--hairline); padding: 1px 8px; border-radius: var(--r-sm); color: var(--muted);">
                                                Difficulty: <strong><?= ucfirst($rec['effort']) ?></strong>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <button class="btn-primary-v2 btn-sm" onclick="App.toggleRecommendation(<?= $rec['id'] ?>, this)" style="align-self: flex-start; padding: 6px 14px; font-size: 0.78rem;">
                                        <?= $isResolved ? 'Mark as Pending' : 'Mark as Resolved' ?>
                                    </button>
                                </div>

                                <div class="rec-desc" style="font-size: 0.84rem; color: var(--body); margin-top: 10px; line-height: 1.5;"><?= htmlspecialchars($rec['description']) ?></div>

                                <?php if ($rec['suggested_fix']): ?>
                                    <!-- Collapsible suggested fix (Area 4 & 9) -->
                                    <details style="margin-top: 12px; background: var(--canvas); border: 1px solid var(--hairline); border-radius: var(--r-md); overflow: hidden;">
                                        <summary style="font-size: 0.78rem; font-weight: 600; color: var(--primary); padding: 10px 14px; cursor: pointer; background: var(--surface-soft); user-select: none;">
                                            How to Fix This
                                        </summary>
                                        <div style="font-size: 0.8rem; padding: 14px; border-top: 1px solid var(--hairline); line-height: 1.6; color: var(--body);">
                                            <?= htmlspecialchars($rec['suggested_fix']) ?>
                                        </div>
                                    </details>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- AI File Generator -->
            <div class="mb-4" id="aiFileGeneratorSection">
                <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">
                    AI File Generator
                    <span style="font-size: 0.75rem; color: var(--primary); font-weight: 500; margin-left: 8px; padding: 2px 8px; background: var(--primary-muted); border-radius: var(--r-pill);">AI Powered</span>
                </h3>

                <div class="ai-gen-grid">
                    <?php
                    $fileTypes = [
                        'robots' => [
                            'label' => 'robots.txt',
                            'desc'  => 'Search engine crawl directives',
                            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="8.5" cy="16" r="1.5"/><circle cx="15.5" cy="16" r="1.5"/><path d="M12 11V5"/><path d="M8 5h8"/><path d="M8 5l-1-3"/><path d="M16 5l1-3"/></svg>',
                        ],
                        'sitemap' => [
                            'label' => 'sitemap.xml',
                            'desc'  => 'XML sitemap for search engines',
                            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>',
                        ],
                        'schema-org' => [
                            'label' => 'Organization Schema',
                            'desc'  => 'Structured data for Organization',
                            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>',
                        ],
                        'llms-txt' => [
                            'label' => 'llms.txt',
                            'desc'  => 'AI/LLM optimization file',
                            'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M9 9h6v6H9z"/><path d="M9 1v3"/><path d="M15 1v3"/><path d="M9 20v3"/><path d="M15 20v3"/><path d="M20 9h3"/><path d="M20 14h3"/><path d="M1 9h3"/><path d="M1 14h3"/></svg>',
                        ],
                    ];
                    ?>
                    <?php foreach ($fileTypes as $typeKey => $typeInfo): ?>
                        <div class="ai-gen-card" id="aiCard-<?= $typeKey ?>">
                            <div class="ai-gen-card-icon">
                                <?= $typeInfo['icon'] ?>
                            </div>
                            <div class="ai-gen-card-body">
                                <div class="ai-gen-card-label"><?= $typeInfo['label'] ?></div>
                                <div class="ai-gen-card-desc"><?= $typeInfo['desc'] ?></div>
                            </div>
                            <button class="btn-primary-v2 btn-sm ai-gen-btn"
                                    id="aiBtn-<?= $typeKey ?>"
                                    onclick="App.generateFile(<?= $auditId ?>, '<?= $typeKey ?>')">
                                Generate
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Preview Area -->
                <div class="ai-gen-preview" id="aiGenPreview" style="display: none;">
                    <div class="ai-gen-preview-header">
                        <div>
                            <span class="ai-gen-preview-title" id="aiGenPreviewTitle">Generated File</span>
                            <span class="ai-gen-preview-filename" id="aiGenPreviewFilename"></span>
                        </div>
                        <div class="ai-gen-toolbar">
                            <button class="btn-ghost btn-sm" onclick="App.copyGeneratedContent()" id="aiCopyBtn">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                Copy
                            </button>
                            <button class="btn-ghost btn-sm" onclick="App.downloadGeneratedFile()" id="aiDownloadBtn">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                Download
                            </button>
                        </div>
                    </div>
                    <div class="ai-gen-code-wrap">
                        <textarea class="ai-gen-code form-control" id="aiGenCode" rows="15" spellcheck="false" style="font-family: var(--font-mono); font-size: 0.85rem; width: 100%; border: 1px solid var(--hairline); border-radius: var(--r-md); padding: 12px; background: var(--surface-soft); color: var(--on-surface); resize: vertical; display: block; margin: 0; box-sizing: border-box;"></textarea>
                    </div>
                </div>

                <!-- Loading State -->
                <div class="ai-gen-loading" id="aiGenLoading" style="display: none;">
                    <div class="v2-spinner" style="width: 24px; height: 24px;"></div>
                    <span>Building and validating file — this may take a few seconds...</span>
                </div>

                <!-- Error State -->
                <div class="ai-gen-error" id="aiGenError" style="display: none;"></div>
            </div>

            <!-- Technical Details Accordion (Area 9) -->
            <div class="mb-4">
                <h3 style="margin: 0 0 16px; font-size: 1rem; font-family: var(--font-body); font-weight: 600;">Technical Details</h3>
                
                <div class="d-flex flex-column gap-2">
                    <!-- Subsection: Page Summary & Metadata -->
                    <details>
                        <summary class="tech-details-summary">Page Summary & Metadata</summary>
                        <div class="tech-details-content" style="padding: 16px 20px;">
                            <table class="table table-sm table-borderless" style="font-size: 0.8rem; margin: 0; color: var(--body);">
                                <tbody>
                                    <tr>
                                        <td style="width: 150px; font-weight: 600; color: var(--muted); padding: 4px 0;">Title Tag:</td>
                                        <td style="padding: 4px 0;"><?= htmlspecialchars($audit['data']['page_summary']['title'] ?? 'N/A') ?></td>
                                    </tr>
                                    <tr>
                                        <td style="font-weight: 600; color: var(--muted); padding: 4px 0;">Meta Description:</td>
                                        <td style="padding: 4px 0;"><?= htmlspecialchars($audit['data']['page_summary']['description'] ?? 'N/A') ?></td>
                                    </tr>
                                    <tr>
                                        <td style="font-weight: 600; color: var(--muted); padding: 4px 0;">Word Count:</td>
                                        <td style="padding: 4px 0;"><?= htmlspecialchars((string)($audit['data']['page_summary']['word_count'] ?? '0')) ?> words</td>
                                    </tr>
                                    <tr>
                                        <td style="font-weight: 600; color: var(--muted); padding: 4px 0;">Image Count:</td>
                                        <td style="padding: 4px 0;"><?= htmlspecialchars((string)($audit['data']['page_summary']['image_count'] ?? '0')) ?> images</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </details>

                    <!-- Subsection: Robots.txt Analysis -->
                    <details>
                        <summary class="tech-details-summary">Robots.txt Analysis</summary>
                        <div class="tech-details-content" style="padding: 16px 20px;">
                            <p style="margin: 0 0 8px; font-size: 0.8rem; color: var(--body);">
                                <strong>Status:</strong> <?= ($audit['data']['robots_analysis']['exists'] ?? false) ? 'Exists' : 'Not found' ?>
                            </p>
                            <?php if (!empty($audit['data']['robots_analysis']['ai_bots'])): ?>
                                <div style="margin: 0; font-size: 0.8rem; color: var(--body);">
                                    <strong>AI Bot Directives:</strong>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <?php foreach ($audit['data']['robots_analysis']['ai_bots'] as $bot => $allowed): ?>
                                            <span style="background: <?= $allowed ? 'rgba(93,184,114,0.1)' : 'rgba(196,85,58,0.1)' ?>; color: <?= $allowed ? 'var(--success)' : 'var(--error)' ?>; font-weight: 600; font-size: 0.72rem; padding: 2px 8px; border-radius: var(--r-sm); border: 1px solid <?= $allowed ? 'rgba(93,184,114,0.2)' : 'rgba(196,85,58,0.2)' ?>;">
                                                <?= htmlspecialchars($bot) ?>: <?= $allowed ? 'Allowed' : 'Blocked' ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </details>

                    <!-- Subsection: Sitemap Analysis -->
                    <details>
                        <summary class="tech-details-summary">Sitemap.xml Analysis</summary>
                        <div class="tech-details-content" style="padding: 16px 20px;">
                            <p style="margin: 0 0 8px; font-size: 0.8rem; color: var(--body);">
                                <strong>Status:</strong> <?= ($audit['data']['sitemap_analysis']['exists'] ?? false) ? 'Exists' : 'Not found' ?>
                            </p>
                            <p style="margin: 0; font-size: 0.8rem; color: var(--body);">
                                <strong>Total URLs Discovered:</strong> <?= htmlspecialchars((string)($audit['data']['sitemap_analysis']['total_urls'] ?? '0')) ?>
                            </p>
                        </div>
                    </details>

                    <!-- Subsection: Raw Audit JSON -->
                    <details>
                        <summary class="tech-details-summary">Raw Audit JSON Data</summary>
                        <div class="tech-details-content" style="padding: 0;">
                            <pre style="margin: 0; padding: 14px; font-family: var(--font-mono); font-size: 0.75rem; background: var(--surface-dark); color: var(--on-dark); overflow-x: auto; max-height: 280px; border-bottom-left-radius: var(--r-md); border-bottom-right-radius: var(--r-md);"><?= htmlspecialchars(json_encode($audit['data'] ?? [], JSON_PRETTY_PRINT)) ?></pre>
                        </div>
                    </details>
                </div>
            </div>

<?php include __DIR__ . '/includes/_footer.php'; ?>
