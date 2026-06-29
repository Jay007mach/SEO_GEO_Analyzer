// OptimAI V2 — Main Application JS
// CRUD modals, audit trigger, recommendations,
// comparison, toasts, tabs, sidebar toggle.

const App = {

    // Toasts
    toast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `v2-toast ${type}`;
        toast.textContent = message;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            toast.style.transition = 'all 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    },

    // Modals
    openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('active');
    },

    closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('active');
    },

    // Projects
    openProjectModal(id = '', name = '', description = '', color = '#cc785c') {
        const titleEl = document.getElementById('projectModalTitle');
        const idEl = document.getElementById('projectId');
        const nameEl = document.getElementById('projectName');
        const descEl = document.getElementById('projectDesc');
        const colorEl = document.getElementById('projectColor');

        if (titleEl) titleEl.textContent = id ? 'Edit Project' : 'New Project';
        if (idEl) idEl.value = id;
        if (nameEl) nameEl.value = name;
        if (descEl) descEl.value = description;
        if (colorEl) colorEl.value = color;

        // Update color picker selection
        document.querySelectorAll('#colorPicker .color-option').forEach(opt => {
            opt.classList.toggle('selected', opt.dataset.color === color);
        });

        this.openModal('projectModal');
    },

    async saveProject(e) {
        e.preventDefault();

        const id = document.getElementById('projectId')?.value;
        const name = document.getElementById('projectName')?.value;
        const description = document.getElementById('projectDesc')?.value;
        const color = document.getElementById('projectColor')?.value;

        const method = id ? 'PUT' : 'POST';
        const body = { name, description, color };
        if (id) body.id = parseInt(id);

        try {
            const res = await fetch('ajax/projects.php', {
                method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body),
            });
            const data = await res.json();

            if (data.success) {
                this.toast(id ? 'Project updated' : 'Project created');
                this.closeModal('projectModal');
                setTimeout(() => location.reload(), 500);
            } else {
                this.toast(data.error || 'Failed to save', 'error');
            }
        } catch (err) {
            this.toast('Network error', 'error');
        }
        return false;
    },

    async archiveProject(id) {
        if (!confirm('Archive this project?')) return;

        try {
            const res = await fetch('ajax/projects.php', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, action: 'archive' }),
            });
            const data = await res.json();

            if (data.success) {
                this.toast('Project archived');
                setTimeout(() => location.reload(), 500);
            } else {
                this.toast(data.error || 'Failed', 'error');
            }
        } catch (err) {
            this.toast('Network error', 'error');
        }
    },

    // Websites
    openWebsiteModal(projectId) {
        const el = document.getElementById('websiteProjectId');
        if (el) el.value = projectId;
        const urlEl = document.getElementById('websiteUrl');
        if (urlEl) urlEl.value = '';
        this.openModal('websiteModal');
    },

    async saveWebsite(e) {
        e.preventDefault();

        const projectId = document.getElementById('websiteProjectId')?.value;
        const url = document.getElementById('websiteUrl')?.value;

        try {
            const res = await fetch('ajax/websites.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ url, project_id: parseInt(projectId) }),
            });
            const data = await res.json();

            if (data.success) {
                this.toast('Website added: ' + data.domain);
                this.closeModal('websiteModal');
                setTimeout(() => location.reload(), 500);
            } else {
                this.toast(data.error || 'Failed to add', 'error');
            }
        } catch (err) {
            this.toast('Network error', 'error');
        }
        return false;
    },

    async deleteWebsite(id, projectId) {
        if (!confirm('Remove this website? All audit history will be deleted.')) return;

        try {
            const res = await fetch('ajax/websites.php', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id }),
            });
            const data = await res.json();

            if (data.success) {
                this.toast('Website removed');
                setTimeout(() => location.reload(), 500);
            } else {
                this.toast(data.error || 'Failed', 'error');
            }
        } catch (err) {
            this.toast('Network error', 'error');
        }
    },

    // Run Audit
    async runAudit(websiteId, projectId) {
        const btn = document.getElementById('auditBtn-' + websiteId);
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="v2-spinner"></span> Analyzing...';
        }

        try {
            const res = await fetch('ajax/run-audit.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ website_id: websiteId, project_id: projectId }),
            });
            const data = await res.json();

            if (data.success) {
                this.toast('Audit complete! Score: ' + data.scores.overall.score);
                setTimeout(() => {
                    window.location.href = data.redirect_url;
                }, 800);
            } else {
                this.toast(data.error || 'Audit failed', 'error');
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = 'Run Audit';
                }
            }
        } catch (err) {
            this.toast('Network error: ' + err.message, 'error');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = 'Run Audit';
            }
        }
    },

    // Recommendations
    async toggleRecommendation(id, btnEl) {
        try {
            const res = await fetch('ajax/recommendations.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ recommendation_id: id }),
            });
            const data = await res.json();

            if (data.success) {
                const card = document.getElementById('rec-' + id);
                if (data.status === 'resolved') {
                    if (card) card.classList.add('resolved');
                    if (btnEl) btnEl.innerHTML = '<span class="status-tag status-resolved">✓ Resolved</span>';
                    this.toast('Marked as resolved');
                } else {
                    if (card) card.classList.remove('resolved');
                    if (btnEl) btnEl.innerHTML = '<span class="status-tag status-pending">○ Pending</span>';
                    this.toast('Marked as pending');
                }
            } else {
                this.toast(data.error || 'Failed', 'error');
            }
        } catch (err) {
            this.toast('Network error', 'error');
        }
    },

    // Comparison
    async compareAudits(currentAuditId) {
        const select = document.getElementById('compareSelect');
        if (!select) return;

        const compareId = select.value;
        if (!compareId) {
            this.toast('Select an audit to compare with', 'warning');
            return;
        }

        const panel = document.getElementById('comparisonPanel');
        const content = document.getElementById('comparisonContent');
        if (!panel || !content) return;

        content.innerHTML = '<div style="text-align:center;padding:20px;"><span class="v2-spinner"></span> Loading comparison...</div>';
        panel.style.display = 'block';

        try {
            const res = await fetch(`ajax/comparison.php?audit_a=${currentAuditId}&audit_b=${compareId}`);
            const data = await res.json();

            if (data.success) {
                this.renderComparison(content, data.comparison);
            } else {
                content.innerHTML = `<div style="color: var(--error);">${data.error || 'Comparison failed'}</div>`;
            }
        } catch (err) {
            content.innerHTML = `<div style="color: var(--error);">Network error</div>`;
        }

        // Scroll to panel
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    renderComparison(el, cmp) {
        const s = cmp.summary;
        const d = cmp.score_deltas;

        const deltaHtml = (val) => {
            if (val > 0) return `<span class="comparison-delta positive">+${val}</span>`;
            if (val < 0) return `<span class="comparison-delta negative">${val}</span>`;
            return `<span class="comparison-delta neutral">0</span>`;
        };

        let html = `
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <div style="text-align: center;">
                        <div class="kpi-label">Overall</div>
                        <div style="font-size: 1.5rem; font-weight: 700;">${deltaHtml(d.overall)}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div style="text-align: center;">
                        <div class="kpi-label">Fixed</div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--success);">${s.fixed_count}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div style="text-align: center;">
                        <div class="kpi-label">New Issues</div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--error);">${s.new_count}</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div style="text-align: center;">
                        <div class="kpi-label">Regressions</div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--warning);">${s.regression_count}</div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col">
                    <table class="v2-table">
                        <thead><tr><th>Category</th><th>Delta</th></tr></thead>
                        <tbody>
                            <tr><td>SEO</td><td>${deltaHtml(d.seo)}</td></tr>
                            <tr><td>GEO</td><td>${deltaHtml(d.geo)}</td></tr>
                            <tr><td>Security</td><td>${deltaHtml(d.security)}</td></tr>
                            <tr><td>Accessibility</td><td>${deltaHtml(d.access)}</td></tr>
                            <tr><td>Best Practices</td><td>${deltaHtml(d.bp)}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        // Fixed issues
        if (cmp.fixed_issues.length > 0) {
            html += `<h4 style="font-size: 0.85rem; font-weight: 600; margin: 16px 0 8px; color: var(--success);">✓ Fixed Issues</h4>`;
            cmp.fixed_issues.forEach(i => {
                html += `<div class="issue-card-v2"><span class="issue-dot pass"></span><div class="issue-body"><div class="issue-name">${i.title}</div><span class="sev-tag sev-tag-${i.severity}">${i.severity}</span></div></div>`;
            });
        }

        // New issues
        if (cmp.new_issues.length > 0) {
            html += `<h4 style="font-size: 0.85rem; font-weight: 600; margin: 16px 0 8px; color: var(--error);">⚠ New Issues</h4>`;
            cmp.new_issues.forEach(i => {
                html += `<div class="issue-card-v2"><span class="issue-dot fail"></span><div class="issue-body"><div class="issue-name">${i.title}</div><span class="sev-tag sev-tag-${i.severity}">${i.severity}</span></div></div>`;
            });
        }

        // Regressions
        if (cmp.regressions.length > 0) {
            html += `<h4 style="font-size: 0.85rem; font-weight: 600; margin: 16px 0 8px; color: var(--warning);">↓ Regressions</h4>`;
            cmp.regressions.forEach(i => {
                html += `<div class="issue-card-v2"><span class="issue-dot fail"></span><div class="issue-body"><div class="issue-name">${i.title}</div><span style="font-size:0.75rem;color:var(--muted);">was ${i.was} → now ${i.now}</span></div></div>`;
            });
        }

        el.innerHTML = html;
    },

    // Tabs
    switchTab(tabBtn) {
        const parent = tabBtn.closest('.v2-card') || tabBtn.closest('.v2-content');
        if (!parent) return;

        // Deactivate all tabs
        parent.querySelectorAll('.v2-tab').forEach(t => t.classList.remove('active'));
        parent.querySelectorAll('.tab-panel').forEach(p => p.style.display = 'none');

        // Activate clicked tab
        tabBtn.classList.add('active');
        const panelId = tabBtn.dataset.tab;
        const panel = document.getElementById(panelId);
        if (panel) panel.style.display = 'block';
    },

    // Color Picker
    initColorPicker() {
        document.querySelectorAll('#colorPicker .color-option').forEach(opt => {
            opt.addEventListener('click', () => {
                document.querySelectorAll('#colorPicker .color-option').forEach(o => o.classList.remove('selected'));
                opt.classList.add('selected');
                const input = document.getElementById('projectColor');
                if (input) input.value = opt.dataset.color;
            });
        });
    },

    // Sidebar Toggle
    initSidebar() {
        const toggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('v2Sidebar');
        if (toggle && sidebar) {
            toggle.addEventListener('click', () => {
                sidebar.classList.toggle('open');
            });
        }
    },

    // Modal click-outside-to-close
    initModals() {
        document.querySelectorAll('.v2-modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) {
                    overlay.classList.remove('active');
                }
            });
        });
    },

    // Init
    init() {
        this.initColorPicker();
        this.initSidebar();
        this.initModals();
    }
};

// Auto-init on DOM ready
document.addEventListener('DOMContentLoaded', () => App.init());
