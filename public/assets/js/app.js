// OptimAI — App JS
// Handles modals, AJAX, toasts, tabs, sidebar toggle.

const App = {

    // Toast notifications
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
        const idEl    = document.getElementById('projectId');
        const nameEl  = document.getElementById('projectName');
        const descEl  = document.getElementById('projectDesc');
        const colorEl = document.getElementById('projectColor');

        if (titleEl) titleEl.textContent = id ? 'Edit Project' : 'New Project';
        if (idEl)    idEl.value    = id;
        if (nameEl)  nameEl.value  = name;
        if (descEl)  descEl.value  = description;
        if (colorEl) colorEl.value = color;

        document.querySelectorAll('#colorPicker .color-option').forEach(opt => {
            opt.classList.toggle('selected', opt.dataset.color === color);
        });

        this.openModal('projectModal');
    },

    async saveProject(e) {
        e.preventDefault();

        const id          = document.getElementById('projectId')?.value;
        const name        = document.getElementById('projectName')?.value;
        const description = document.getElementById('projectDesc')?.value;
        const color       = document.getElementById('projectColor')?.value;

        const body = { name, description, color };
        if (id) body.id = parseInt(id);

        try {
            const res  = await fetch('ajax/projects.php', {
                method: id ? 'PUT' : 'POST',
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
        } catch {
            this.toast('Network error', 'error');
        }
        return false;
    },

    async archiveProject(id) {
        if (!confirm('Archive this project?')) return;

        try {
            const res  = await fetch('ajax/projects.php', {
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
        } catch {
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
        const url       = document.getElementById('websiteUrl')?.value;

        try {
            const res  = await fetch('ajax/websites.php', {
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
        } catch {
            this.toast('Network error', 'error');
        }
        return false;
    },

    async deleteWebsite(id) {
        if (!confirm('Remove this website? All audit history will be deleted.')) return;

        try {
            const res  = await fetch('ajax/websites.php', {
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
        } catch {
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

        const modal = document.getElementById('globalLoadingModal');
        const statusText = document.getElementById('loadingStatusText');
        const progressBar = document.getElementById('loadingProgressBar');

        if (modal) {
            modal.style.display = 'flex';
            modal.classList.add('active');
        }

        const steps = [
            { id: 'step-download', text: 'Downloading Website...', pct: 15 },
            { id: 'step-html', text: 'Parsing HTML structure...', pct: 30 },
            { id: 'step-seo', text: 'Running SEO check...', pct: 50 },
            { id: 'step-geo', text: 'Running GEO (AI Search) check...', pct: 70 },
            { id: 'step-sec', text: 'Checking security configurations...', pct: 85 },
            { id: 'step-report', text: 'Assembling final report...', pct: 95 }
        ];

        let currentStepIdx = 0;
        
        // Reset all bullets
        document.querySelectorAll('.loading-step').forEach(el => {
            el.style.color = 'var(--faint)';
            const bullet = el.querySelector('.step-bullet');
            if (bullet) bullet.style.background = 'rgba(255,255,255,0.2)';
        });

        const updateProgress = () => {
            if (currentStepIdx < steps.length) {
                const step = steps[currentStepIdx];
                if (statusText) statusText.textContent = step.text;
                if (progressBar) progressBar.style.width = step.pct + '%';
                
                const stepEl = document.getElementById(step.id);
                if (stepEl) {
                    stepEl.style.color = 'var(--on-dark)';
                    const bullet = stepEl.querySelector('.step-bullet');
                    if (bullet) bullet.style.background = 'var(--primary)';
                }
                currentStepIdx++;
            }
        };

        updateProgress();
        const progressInterval = setInterval(updateProgress, 15000);

        try {
            const res  = await fetch('ajax/run-audit.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ website_id: websiteId, project_id: projectId }),
            });
            const data = await res.json();

            clearInterval(progressInterval);
            if (progressBar) progressBar.style.width = '100%';

            if (data.success) {
                if (statusText) statusText.textContent = 'Audit complete! Redirecting...';
                this.toast('Audit complete — Score: ' + data.scores.overall.score);
                setTimeout(() => {
                    if (modal) modal.style.display = 'none';
                    window.location.href = data.redirect_url;
                }, 800);
            } else {
                if (modal) modal.style.display = 'none';
                this.toast(data.error || 'Audit failed', 'error');
                if (btn) { btn.disabled = false; btn.innerHTML = 'Run Audit'; }
            }
        } catch (err) {
            clearInterval(progressInterval);
            if (modal) modal.style.display = 'none';
            this.toast('Network error: ' + err.message, 'error');
            if (btn) { btn.disabled = false; btn.innerHTML = 'Run Audit'; }
        }
    },

    // Recommendations
    async toggleRecommendation(id, btnEl) {
        try {
            const res  = await fetch('ajax/recommendations.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ recommendation_id: id }),
            });
            const data = await res.json();

            if (data.success) {
                const card = document.getElementById('rec-' + id);
                if (data.status === 'resolved') {
                    card?.classList.add('resolved');
                    if (btnEl) btnEl.innerHTML = '<span class="status-tag status-resolved">✓ Resolved</span>';
                    this.toast('Marked as resolved');
                } else {
                    card?.classList.remove('resolved');
                    if (btnEl) btnEl.innerHTML = '<span class="status-tag status-pending">○ Pending</span>';
                    this.toast('Marked as pending');
                }
            } else {
                this.toast(data.error || 'Failed', 'error');
            }
        } catch {
            this.toast('Network error', 'error');
        }
    },

    // AI File Generator
    _lastGenerated: { content: '', filename: '' },

    async generateFile(auditId, fileType) {
        const btn = document.getElementById('aiBtn-' + fileType);
        const preview = document.getElementById('aiGenPreview');
        const loading = document.getElementById('aiGenLoading');
        const errorEl = document.getElementById('aiGenError');
        const codeEl  = document.getElementById('aiGenCode');
        const titleEl = document.getElementById('aiGenPreviewTitle');
        const fnameEl = document.getElementById('aiGenPreviewFilename');

        // Reset states
        if (preview) preview.style.display = 'none';
        if (errorEl) { errorEl.style.display = 'none'; errorEl.textContent = ''; }
        if (loading) loading.style.display = 'flex';

        // Highlight active card
        document.querySelectorAll('.ai-gen-card').forEach(c => c.classList.remove('active'));
        const card = document.getElementById('aiCard-' + fileType);
        if (card) card.classList.add('active');

        // Disable button
        const origText = btn ? btn.innerHTML : 'Generate';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="v2-spinner" style="width:14px;height:14px;"></span>';
        }

        try {
            const res  = await fetch('ajax/generate-file.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ audit_id: auditId, file_type: fileType }),
            });
            const data = await res.json();

            if (loading) loading.style.display = 'none';

            if (data.success) {
                this._lastGenerated = { content: data.content, filename: data.filename };

                if (codeEl)  codeEl.value = data.content;
                if (titleEl) titleEl.textContent = data.filename;
                if (fnameEl) fnameEl.textContent = fileType;
                if (preview) {
                    preview.style.display = 'block';
                    preview.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                this.toast('File generated successfully');
            } else {
                if (errorEl) {
                    errorEl.textContent = data.error || 'Generation failed';
                    errorEl.style.display = 'block';
                }
                this.toast(data.error || 'Generation failed', 'error');
            }
        } catch (err) {
            if (loading) loading.style.display = 'none';
            if (errorEl) {
                errorEl.textContent = 'Network error: ' + err.message;
                errorEl.style.display = 'block';
            }
            this.toast('Network error', 'error');
        }

        // Re-enable button
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origText;
        }
    },

    copyGeneratedContent() {
        const codeEl = document.getElementById('aiGenCode');
        const content = codeEl ? codeEl.value : '';
        if (!content) {
            this.toast('Nothing to copy', 'error');
            return;
        }

        navigator.clipboard.writeText(content).then(() => {
            this.toast('Copied to clipboard');
            const btn = document.getElementById('aiCopyBtn');
            if (btn) {
                const orig = btn.innerHTML;
                btn.innerHTML = '✓ Copied';
                setTimeout(() => { btn.innerHTML = orig; }, 2000);
            }
        }).catch(() => {
            // Fallback for older browsers
            const ta = document.createElement('textarea');
            ta.value = content;
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            this.toast('Copied to clipboard');
        });
    },

    async downloadGeneratedFile() {
        const { filename, fileType } = this._lastGenerated;
        const codeEl = document.getElementById('aiGenCode');
        const content = codeEl ? codeEl.value : '';
        const errorEl = document.getElementById('aiGenError');
        
        if (!content || !filename) {
            this.toast('Nothing to download', 'error');
            return;
        }
        
        // Hide previous errors
        if (errorEl) {
            errorEl.style.display = 'none';
            errorEl.innerHTML = '';
        }

        const btn = document.getElementById('aiDownloadBtn');
        const origText = btn ? btn.innerHTML : 'Download';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="v2-spinner" style="width:12px;height:12px;margin-right:6px;"></span> Validating...';
        }

        try {
            const res = await fetch('ajax/validate-file.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ file_type: fileType, content: content }),
            });
            const data = await res.json();

            if (data.valid) {
                // Validation passed, proceed to export
                const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
                const url  = URL.createObjectURL(blob);
                const a    = document.createElement('a');
                a.href     = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
                this.toast('Downloaded ' + filename);
            } else {
                // Validation failed
                if (errorEl) {
                    errorEl.innerHTML = '<strong>Validation Failed before Export:</strong><br/>' + (data.errors || []).join('<br/>');
                    errorEl.style.display = 'block';
                }
                this.toast('Validation failed. See errors above.', 'error');
            }
        } catch (err) {
            if (errorEl) {
                errorEl.textContent = 'Validation network error: ' + err.message;
                errorEl.style.display = 'block';
            }
            this.toast('Network error during validation', 'error');
        }

        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origText;
        }
    },

    // Tabs
    switchTab(tabBtn) {
        const parent = tabBtn.closest('.v2-card') || tabBtn.closest('.v2-content');
        if (!parent) return;

        parent.querySelectorAll('.v2-tab').forEach(t => t.classList.remove('active'));
        parent.querySelectorAll('.tab-panel').forEach(p => p.style.display = 'none');

        tabBtn.classList.add('active');
        const panel = document.getElementById(tabBtn.dataset.tab);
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

    // Sidebar mobile toggle
    initSidebar() {
        const toggle  = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('v2Sidebar');
        if (toggle && sidebar) {
            toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
        }
    },

    // Click-outside to close modals
    initModals() {
        document.querySelectorAll('.v2-modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) overlay.classList.remove('active');
            });
        });
    },

    init() {
        this.initColorPicker();
        this.initSidebar();
        this.initModals();
    },
};

document.addEventListener('DOMContentLoaded', () => App.init());
