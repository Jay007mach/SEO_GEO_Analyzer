<?php
// V2 Header — Top bar with breadcrumbs
?>
<header class="v2-header">
    <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>

    <nav class="header-breadcrumb" aria-label="Breadcrumb">
        <?php if (isset($breadcrumbs) && is_array($breadcrumbs)): ?>
            <?php foreach ($breadcrumbs as $i => $crumb): ?>
                <?php if ($i > 0): ?><span class="separator">›</span><?php endif; ?>
                <?php if ($i === count($breadcrumbs) - 1): ?>
                    <span class="current"><?= htmlspecialchars($crumb['label']) ?></span>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($crumb['url']) ?>"><?= htmlspecialchars($crumb['label']) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <span class="current">Dashboard</span>
        <?php endif; ?>
    </nav>

    <div class="header-actions">
        <span style="font-size: 0.75rem; color: var(--muted);"><?= date('M j, Y') ?></span>
    </div>
</header>
