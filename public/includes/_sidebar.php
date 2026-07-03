<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="v2-sidebar" id="v2Sidebar">
    <a href="dashboard.php" class="sidebar-brand">
        <span class="brand-dot"></span>
        <span>OptimAI</span>
    </a>

    <div class="sidebar-section">
        <div class="sidebar-label">Navigation</div>
        <ul class="sidebar-nav">
            <li>
                <a href="dashboard.php" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    Dashboard
                </a>
            </li>
            <li>
                <a href="projects.php" class="<?= in_array($currentPage, ['projects', 'project-view']) ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                    Projects
                </a>
            </li>
            <li>
                <a href="audits.php" class="<?= in_array($currentPage, ['audits', 'audit-view']) ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    Audits
                </a>
            </li>
        </ul>
    </div>



    <div class="sidebar-footer">OptimAI</div>
</aside>
