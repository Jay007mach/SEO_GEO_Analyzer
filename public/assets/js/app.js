/*
--------------------------------------------------
app.js — Main Application Logic v3 (Editorial Theme)

Handles:
- AJAX form submission with animated checklist
- Full report rendering on results.php
- Audit card generation (replacing table rows)
- AI Crawler rendering
- Issue severity counting
- Quick wins
--------------------------------------------------
*/

// ===================================
// Primary bots — shown large with company
// ===================================
const PRIMARY_BOTS = [
    { name: 'GPTBot',           company: 'ChatGPT / OpenAI' },
    { name: 'ClaudeBot',        company: 'Claude / Anthropic' },
    { name: 'PerplexityBot',    company: 'Perplexity AI' },
    { name: 'Google-Extended',  company: 'Google AI / Bard' },
];

const SECONDARY_BOTS = [
    'anthropic-ai', 'CCBot', 'Bytespider', 'Applebot-Extended',
    'FacebookBot', 'Diffbot', 'YouBot', 'cohere-ai'
];

// ===================================
// Submit URL for analysis
// ===================================
async function submitAnalysis() {

    const urlInput   = document.getElementById('urlInput');
    const errorAlert = document.getElementById('errorAlert');
    const overlay    = document.getElementById('loadingOverlay');

    if (!urlInput) return;

    let url = urlInput.value.trim();

    if (!url) {
        showError('Please enter a website URL.');
        return;
    }

    // Ensure URL has protocol
    if (!/^https?:\/\//i.test(url)) {
        url = 'https://' + url;
    }

    // Basic URL validation
    try {
        new URL(url);
    } catch (e) {
        showError('Invalid URL format. Please enter a valid website URL.');
        return;
    }

    // Hide previous errors
    if (errorAlert) errorAlert.classList.add('d-none');

    // Show loading overlay and start checklist animation
    if (overlay) overlay.classList.add('active');
    startLoadingChecklist();

    try {

        const response = await fetch('analyze.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ url: url })
        });

        const data = await response.json();

        stopLoadingChecklist();

        if (data.error) {
            if (overlay) overlay.classList.remove('active');
            showError(data.error);
            return;
        }

        // Store result and redirect
        sessionStorage.setItem('seoReport', JSON.stringify(data));
        window.location = 'results.php';

    } catch (err) {

        stopLoadingChecklist();
        if (overlay) overlay.classList.remove('active');
        showError('Network error: Could not connect to the analyzer. ' + err.message);

    }

}

// ===================================
// Loading checklist animation
// ===================================
let _checklistInterval = null;
let _currentStep = 0;

function startLoadingChecklist() {

    _currentStep = 0;

    // Reset all steps
    for (let i = 0; i < 5; i++) {
        const el = document.getElementById('lstep-' + i);
        if (el) {
            el.classList.remove('active', 'done');
        }
    }

    // Activate first step
    const first = document.getElementById('lstep-0');
    if (first) first.classList.add('active');

    _checklistInterval = setInterval(function() {

        // Mark current as done
        const current = document.getElementById('lstep-' + _currentStep);
        if (current) {
            current.classList.remove('active');
            current.classList.add('done');
        }

        _currentStep++;

        if (_currentStep < 5) {
            const next = document.getElementById('lstep-' + _currentStep);
            if (next) next.classList.add('active');
        } else {
            // All done — keep last active
            const last = document.getElementById('lstep-4');
            if (last) {
                last.classList.remove('done');
                last.classList.add('active');
            }
            clearInterval(_checklistInterval);
        }

    }, 2500);

}

function stopLoadingChecklist() {
    if (_checklistInterval) {
        clearInterval(_checklistInterval);
        _checklistInterval = null;
    }
}

// ===================================
// Show error alert
// ===================================
function showError(message) {
    const errorAlert = document.getElementById('errorAlert');
    if (errorAlert) {
        errorAlert.textContent = message;
        errorAlert.classList.remove('d-none');
    }
}

// ===================================
// Render the full report on results.php
// ===================================
function renderReport() {

    const raw = sessionStorage.getItem('seoReport');

    if (!raw) {
        window.location = 'index.php';
        return;
    }

    let data;
    try {
        data = JSON.parse(raw);
    } catch (e) {
        window.location = 'index.php';
        return;
    }

    if (data.error) {
        window.location = 'index.php';
        return;
    }

    // 1. Update document title
    try {
        const hostname = new URL(data.final_url || data.url).hostname;
        const overallScore = (data.scores && data.scores.overall) ? data.scores.overall.score : '?';
        document.title = 'OptimAI — ' + hostname + ' (' + overallScore + '/100)';
    } catch (e) {
        // keep default title
    }

    // 2. Page Info Bar
    const urlEl = document.getElementById('analyzedUrl');
    if (urlEl) {
        let displayUrl = data.final_url || data.url;
        try {
            const parsed = new URL(displayUrl);
            const domainDisplay = parsed.hostname + (parsed.pathname !== '/' ? parsed.pathname : '');
            urlEl.textContent = domainDisplay.length > 50 ? domainDisplay.substring(0, 50) + '...' : domainDisplay;
        } catch (e) {
            urlEl.textContent = displayUrl;
        }
        urlEl.href = data.final_url || data.url;
        urlEl.title = data.final_url || data.url;
    }

    const cmsEl = document.getElementById('cmsBadge');
    if (cmsEl) cmsEl.textContent = data.cms || 'Unknown';

    const rtEl = document.getElementById('responseTime');
    if (rtEl) {
        const ms = data.response_time_ms;
        let rtClass = 'response-time-fast'; // Using CSS vars mapped to fast/med/slow
        if (ms >= 2000) rtClass = 'response-time-slow';
        else if (ms >= 1000) rtClass = 'response-time-medium';
        rtEl.textContent = ms + 'ms';
        rtEl.className = 'fw-medium ' + rtClass;
    }

    const psEl = document.getElementById('pageSize');
    if (psEl) psEl.textContent = data.page_size_kb + ' KB';

    const atEl = document.getElementById('analyzedAt');
    if (atEl) atEl.textContent = data.analyzed_at;

    // 3. Score cards + charts
    if (typeof renderScoreRings === 'function') {
        renderScoreRings(data.scores);
    }

    // 4. Score status text + failed check counts
    renderScoreStatus(data.scores, data.checks);

    // 5. AI Crawler Access
    if (data.robots_analysis && data.robots_analysis.ai_bots) {
        renderBotRows(data.robots_analysis.ai_bots);
    }

    // 6. Issue Summary
    const allChecks = [
        ...(data.checks.seo || []),
        ...(data.checks.geo || []),
        ...(data.checks.security || []),
        ...(data.checks.accessibility || []),
        ...(data.checks.best_practices || []),
    ];
    const counts = countIssuesBySeverity(allChecks);

    const critEl = document.getElementById('count-critical');
    const highEl = document.getElementById('count-high');
    const medEl  = document.getElementById('count-medium');
    const lowEl  = document.getElementById('count-low');

    if (critEl) critEl.textContent = counts.critical;
    if (highEl) highEl.textContent = counts.high;
    if (medEl)  medEl.textContent  = counts.medium;
    if (lowEl)  lowEl.textContent  = counts.low;

    // 7. Audit Results (Cards)
    const categories = ['seo', 'geo', 'security', 'accessibility', 'best_practices'];
    categories.forEach(cat => {
        if (data.checks[cat]) {
            renderAuditCards(data.checks[cat], 'tbody-' + cat);
        }
    });

    // 8. Tab failure dots
    addTabFailureDots(data.checks);

    // 9. Quick wins
    renderQuickWins(allChecks);

    // 10. Page summary
    renderPageSummary(data.page_summary);

    // 11. Link health
    renderBrokenLinks(data.broken_links);

}

// ===================================
// Score status text + failed counts per category
// ===================================
function renderScoreStatus(scores, checks) {

    if (!scores) return;

    // Overall status
    const overallStatusEl = document.getElementById('score-overall-status');
    if (overallStatusEl && scores.overall) {
        overallStatusEl.textContent = getScoreStatusText(scores.overall.score);
    }

    // Category failed counts
    const catMap = {
        seo: checks.seo || [],
        geo: checks.geo || [],
        security: checks.security || [],
        accessibility: checks.accessibility || [],
        best_practices: checks.best_practices || [],
    };

    Object.entries(catMap).forEach(([cat, checkArr]) => {
        const failsEl = document.getElementById('score-' + cat + '-fails');
        if (failsEl) {
            const failed = checkArr.filter(c => c.status !== 'pass').length;
            const total  = checkArr.length;
            if (failed > 0) {
                failsEl.textContent = failed + ' issue' + (failed !== 1 ? 's' : '') + ' of ' + total;
                failsEl.style.color = failed >= 3 ? 'var(--sev-critical)' : 'var(--sev-high)';
            } else {
                failsEl.textContent = 'All ' + total + ' passing';
                failsEl.style.color = 'var(--sev-pass)';
            }
        }
    });

}

function getScoreStatusText(score) {
    if (score >= 90) return 'Excellent — Ready for AI Search';
    if (score >= 75) return 'Good — Minor improvements needed';
    if (score >= 55) return 'Average — Several issues to address';
    if (score >= 35) return 'Poor — Significant gaps';
    return 'Critical — Major work required';
}

// ===================================
// Render audit cards (Replacing old tables)
// ===================================
function renderAuditCards(checks, containerId) {

    const container = document.getElementById(containerId);
    if (!container) return;

    // Sort: fail first, warning second, pass last
    const order = { 'fail': 0, 'warning': 1, 'pass': 2 };
    const sorted = [...checks].sort((a, b) => {
        const aO = order[a.status] !== undefined ? order[a.status] : 3;
        const bO = order[b.status] !== undefined ? order[b.status] : 3;
        return aO - bO;
    });

    let html = '';

    sorted.forEach(check => {

        const status   = check.status || 'pass';
        const severity = check.severity || 'low';

        // Card Border Class
        let cardClass = '';
        if (status === 'fail') {
            cardClass = (severity === 'critical') ? 'audit-card-critical' :
                        (severity === 'high')     ? 'audit-card-high'     : 'audit-card-warning';
        } else if (status === 'warning') {
            cardClass = 'audit-card-warning';
        } else {
            cardClass = 'audit-card-pass';
        }

        // Status dot
        const dotClass = status === 'pass' ? 'audit-dot-pass' :
                         status === 'fail' ? 'audit-dot-fail' : 'audit-dot-warning';

        // Severity tag class
        const tagClass = 'sev-tag-' + severity;

        // Impact
        let impactHtml;
        if (status === 'pass') {
            impactHtml = '<span style="color: var(--sev-pass); font-weight: 600;">Pass</span>';
        } else {
            const impColor = status === 'warning' ? 'var(--sev-high)' : 'var(--sev-critical)';
            impactHtml = '<span style="color:' + impColor + ';">-' + check.deduction + ' pts</span>';
        }

        html += '<div class="audit-card ' + cardClass + '">';
        html += '<div class="audit-dot ' + dotClass + '"></div>';
        
        html += '<div class="audit-card-body">';
        html += '<div class="audit-card-name">' + escapeHtml(check.name) + '</div>';
        html += '<div class="audit-card-detail">' + escapeHtml(check.detail) + '</div>';
        
        html += '<div class="audit-card-meta">';
        html += '<span class="audit-severity-tag ' + tagClass + '">' + severity + '</span>';
        html += '</div>';
        
        html += '</div>'; // end body
        
        html += '<div class="audit-impact">' + impactHtml + '</div>';
        html += '</div>'; // end card

    });

    container.innerHTML = html;

}

// ===================================
// Render AI bot rows
// ===================================
function renderBotRows(aiBotsData) {

    const primaryContainer   = document.getElementById('botsPrimaryContainer');
    const secondaryContainer = document.getElementById('botsSecondaryContainer');

    if (!primaryContainer || !secondaryContainer) return;

    let primaryHtml   = '';
    let secondaryHtml = '';

    // Primary bots — 4 large items
    PRIMARY_BOTS.forEach(botDef => {
        const status = aiBotsData[botDef.name];
        if (!status) return;

        const allowed     = status.allowed;
        const rowClass    = allowed ? 'bot-row-allowed' : 'bot-row-blocked';
        const iconClass   = allowed ? 'bot-status-allowed' : 'bot-status-blocked';
        const iconSymbol  = allowed ? '✓' : '✗';

        primaryHtml += '<div class="col-md-6">';
        primaryHtml += '<div class="bot-row ' + rowClass + '">';
        primaryHtml += '<span class="bot-status-icon ' + iconClass + '">' + iconSymbol + '</span>';
        primaryHtml += '<div style="flex:1; min-width:0;">';
        primaryHtml += '<div class="bot-name">' + escapeHtml(botDef.name) + '</div>';
        primaryHtml += '<div class="bot-rule">' + escapeHtml(status.rule) + '</div>';
        primaryHtml += '</div>';
        primaryHtml += '<span class="bot-company">' + escapeHtml(botDef.company) + '</span>';
        primaryHtml += '</div>';
        primaryHtml += '</div>';
    });

    // Secondary bots — 8 smaller items
    SECONDARY_BOTS.forEach(botName => {
        const status = aiBotsData[botName];
        if (!status) return;

        const allowed    = status.allowed;
        const rowClass   = allowed ? 'bot-row-allowed' : 'bot-row-blocked';
        const iconClass  = allowed ? 'bot-status-allowed' : 'bot-status-blocked';
        const iconSymbol = allowed ? '✓' : '✗';

        secondaryHtml += '<div class="col-sm-6 col-lg-3">';
        secondaryHtml += '<div class="bot-row ' + rowClass + '" style="padding: 8px 12px;">';
        secondaryHtml += '<span class="bot-status-icon ' + iconClass + '" style="font-size:0.75rem;">' + iconSymbol + '</span>';
        secondaryHtml += '<span class="bot-name" style="font-size:0.8rem;">' + escapeHtml(botName) + '</span>';
        secondaryHtml += '</div>';
        secondaryHtml += '</div>';
    });

    primaryContainer.innerHTML   = primaryHtml;
    secondaryContainer.innerHTML = secondaryHtml;

}

// ===================================
// Add failure indicator dots to tab labels
// ===================================
function addTabFailureDots(checks) {

    const catMap = {
        seo:            checks.seo || [],
        geo:            checks.geo || [],
        security:       checks.security || [],
        accessibility:  checks.accessibility || [],
        best_practices: checks.best_practices || [],
    };

    Object.entries(catMap).forEach(([cat, checkArr]) => {

        const tabBtn = document.getElementById('tab-' + cat);
        if (!tabBtn) return;

        const hasCriticalHigh = checkArr.some(c =>
            c.status !== 'pass' && (c.severity === 'critical' || c.severity === 'high')
        );
        const hasMedium = checkArr.some(c =>
            c.status !== 'pass' && c.severity === 'medium'
        );

        // Remove existing dots
        const existing = tabBtn.querySelector('.tab-fail-dot');
        if (existing) existing.remove();

        if (hasCriticalHigh) {
            const dot = document.createElement('span');
            dot.className = 'tab-fail-dot tab-fail-dot-red';
            tabBtn.appendChild(dot);
        } else if (hasMedium) {
            const dot = document.createElement('span');
            dot.className = 'tab-fail-dot tab-fail-dot-amber';
            tabBtn.appendChild(dot);
        }

        // Update tab count badge
        const countEl = document.getElementById('tabcount-' + cat);
        if (countEl) {
            const failed = checkArr.filter(c => c.status !== 'pass').length;
            const total  = checkArr.length;
            countEl.textContent = failed > 0 ? (failed + '/' + total) : total;
        }

    });

}

// ===================================
// Count issues by severity
// ===================================
function countIssuesBySeverity(allChecks) {

    const counts = { critical: 0, high: 0, medium: 0, low: 0 };

    allChecks.forEach(check => {
        if (check.status !== 'pass' && check.severity) {
            if (counts[check.severity] !== undefined) {
                counts[check.severity]++;
            }
        }
    });

    return counts;

}

// ===================================
// Render quick wins (top 3 failed checks)
// ===================================
function renderQuickWins(allChecks) {

    const container = document.getElementById('quickWinsContainer');
    if (!container) return;

    const failed = allChecks
        .filter(c => c.status === 'fail' || c.status === 'warning')
        .sort((a, b) => b.deduction - a.deduction)
        .slice(0, 3);

    if (failed.length === 0) {
        container.innerHTML = '<p style="color: var(--text-muted); font-size: 0.85rem;">All checks are passing — no quick wins needed.</p>';
        return;
    }

    let html = '';
    failed.forEach((check, idx) => {

        const severity = check.severity || 'medium';
        const cardClass = 'quick-win-card quick-win-card-' + severity;

        // Extract action suggestion
        const detailText = check.detail || '';
        const actionParts = detailText.split(' — ');
        const problemText = actionParts[0] || detailText;
        const actionText  = actionParts[1] ? actionParts[1] : '';

        html += '<div class="' + cardClass + '">';
        html += '<div class="qw-number">' + (idx + 1) + '</div>';
        html += '<div class="qw-body">';
        html += '<div class="qw-name">' + escapeHtml(check.name) + '</div>';
        html += '<div class="qw-detail">' + escapeHtml(problemText) + '</div>';
        if (actionText) {
            html += '<div class="qw-action">' + escapeHtml(actionText) + '</div>';
        }
        html += '</div>';
        html += '<div class="qw-impact">-' + check.deduction + ' pts</div>';
        html += '</div>';

    });

    container.innerHTML = html;

}

// ===================================
// Render page summary table
// ===================================
function renderPageSummary(summary) {

    const tbody = document.getElementById('pageSummaryTable');
    if (!tbody || !summary) return;

    const checkIcon = (val) => val
        ? '<span style="color:var(--sev-pass); font-weight:600;">Found</span>'
        : '<span style="color:var(--sev-critical); font-weight:600;">Missing</span>';

    const rows = [
        ['Title',          summary.title || '—'],
        ['Description',    summary.description
                           ? summary.description.substring(0, 140) + (summary.description.length > 140 ? '...' : '')
                           : '—'],
        ['Word Count',     summary.word_count + ' words'],
        ['Images',         summary.image_count + ' total, ' + summary.webp_count + ' WEBP'],
        ['Internal Links', summary.internal_link_count],
        ['Schema Types',   (summary.schema_types && summary.schema_types.length > 0)
                           ? summary.schema_types.join(', ')
                           : 'None'],
        ['robots.txt',     null, checkIcon(summary.has_robots_txt)],
        ['sitemap.xml',    null, summary.has_sitemap_xml
                           ? '<span style="color:var(--sev-pass); font-weight:600;">Found (' + summary.sitemap_url_count + ' URLs)</span>'
                           : '<span style="color:var(--sev-critical); font-weight:600;">Missing</span>'],
        ['llms.txt',       null, checkIcon(summary.has_llms_txt)],
        ['llms-full.txt',  null, checkIcon(summary.has_llms_full_txt)],
    ];

    let html = '';
    rows.forEach(([label, value, rawHtml]) => {
        html += '<tr style="border-bottom: 1px solid var(--border);">';
        html += '<td style="width:160px; color: var(--text-faint); font-size:0.75rem; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 600; padding: 12px 0;">' + label + '</td>';
        if (rawHtml !== undefined) {
            html += '<td style="font-size:0.86rem; padding: 12px 0;">' + rawHtml + '</td>';
        } else {
            html += '<td style="font-size:0.86rem; color: var(--text-heading); font-weight: 500; padding: 12px 0;">' + escapeHtml(String(value)) + '</td>';
        }
        html += '</tr>';
    });

    tbody.innerHTML = html;

}

// ===================================
// Render link health table
// ===================================
function renderBrokenLinks(links) {

    const tbody = document.getElementById('brokenLinksTable');
    if (!tbody) return;

    if (!links || links.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3" style="color: var(--text-muted); font-size:0.85rem; text-align:center; padding: 24px;">No links sampled</td></tr>';
        return;
    }

    let html = '';
    links.forEach(link => {

        const rowClass  = link.broken ? 'link-row-broken' : 'link-row-ok';
        const httpColor = link.status >= 400 ? 'var(--sev-critical)' : link.status >= 300 ? 'var(--sev-high)' : 'var(--sev-pass)';

        html += '<tr class="' + rowClass + '">';
        html += '<td style="font-size:0.85rem; max-width:400px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; padding: 10px 8px; color: var(--text-heading); font-weight: 500;">' + escapeHtml(link.url) + '</td>';
        html += '<td class="text-center" style="padding: 10px 8px;"><span style="font-size:0.8rem; font-weight:700; color:' + httpColor + ';">' + link.status + '</span></td>';

        if (link.broken) {
            html += '<td class="text-center" style="padding: 10px 8px;"><span style="font-size:0.8rem; color:var(--sev-critical); font-weight:600;">Broken</span></td>';
        } else {
            html += '<td class="text-center" style="padding: 10px 8px; display:flex; align-items:center; justify-content:center; gap:6px;"><span class="audit-dot audit-dot-pass" style="margin:0;"></span><span style="font-size:0.8rem; color:var(--sev-pass); font-weight: 500;">Healthy</span></td>';
        }

        html += '</tr>';

    });

    tbody.innerHTML = html;

}

// ===================================
// Escape HTML entities
// ===================================
function escapeHtml(str) {
    if (typeof str !== 'string') return '';
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}
