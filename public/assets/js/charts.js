// OptimAI V2 — Chart.js Dashboard Charts
// Score Trend Line + Severity Donut

const Charts = {

    colors: {
        overall:  '#cc785c',
        seo:      '#cc785c',
        geo:      '#8B7355',
        security: '#C4553A',
        access:   '#5B8C5A',
        bp:       '#9A7B4F',
        critical: '#C4553A',
        warning:  '#d4a017',
        info:     '#5d8fb8',
        pass:     '#5db872',
    },

    fontFamily: "'Inter', sans-serif",

    /**
     * Render multi-series score trend line chart.
     */
    renderTrendChart(canvasId, data) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !data || data.length === 0) {
            // Show empty state
            if (canvas) {
                const parent = canvas.parentElement;
                if (parent) {
                    parent.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--muted);font-size:0.85rem;">No trend data yet. Run your first audit to see score trends.</div>';
                }
            }
            return;
        }

        const labels = data.map(d => {
            const date = new Date(d.date);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        });

        const datasets = [
            { label: 'Overall',  data: data.map(d => d.overall),  borderColor: this.colors.overall,  tension: 0.3, borderWidth: 2.5, pointRadius: 3 },
            { label: 'SEO',      data: data.map(d => d.seo),      borderColor: this.colors.seo,      tension: 0.3, borderWidth: 1.5, pointRadius: 2, borderDash: [5, 3] },
            { label: 'GEO',      data: data.map(d => d.geo),      borderColor: this.colors.geo,      tension: 0.3, borderWidth: 1.5, pointRadius: 2, borderDash: [5, 3] },
            { label: 'Security', data: data.map(d => d.security), borderColor: this.colors.security, tension: 0.3, borderWidth: 1.5, pointRadius: 2, borderDash: [5, 3] },
            { label: 'Access',   data: data.map(d => d.access),   borderColor: this.colors.access,   tension: 0.3, borderWidth: 1.5, pointRadius: 2, borderDash: [5, 3] },
            { label: 'Best P.',  data: data.map(d => d.bp),       borderColor: this.colors.bp,       tension: 0.3, borderWidth: 1.5, pointRadius: 2, borderDash: [5, 3] },
        ];

        // Add background fill to overall line
        datasets[0].fill = {
            target: 'origin',
            above: 'rgba(204, 120, 92, 0.06)',
        };

        new Chart(canvas, {
            type: 'line',
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        ticks: {
                            font: { family: this.fontFamily, size: 11 },
                            color: '#a8a29e',
                            stepSize: 20,
                        },
                        grid: {
                            color: 'rgba(230, 223, 216, 0.5)',
                        },
                    },
                    x: {
                        ticks: {
                            font: { family: this.fontFamily, size: 11 },
                            color: '#a8a29e',
                            maxRotation: 0,
                            maxTicksLimit: 10,
                        },
                        grid: { display: false },
                    },
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { family: this.fontFamily, size: 11 },
                            color: '#6c6a64',
                            padding: 16,
                            usePointStyle: true,
                            pointStyleWidth: 8,
                        },
                    },
                    tooltip: {
                        backgroundColor: '#181715',
                        titleFont: { family: this.fontFamily },
                        bodyFont: { family: this.fontFamily, size: 12 },
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => ` ${ctx.dataset.label}: ${ctx.parsed.y}/100`,
                        },
                    },
                },
            },
        });
    },

    /**
     * Render severity donut chart.
     */
    renderSeverityChart(canvasId, data) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        const counts = [
            parseInt(data.critical_count) || 0,
            parseInt(data.warning_count) || 0,
            parseInt(data.info_count) || 0,
            parseInt(data.pass_count) || 0,
        ];

        const total = counts.reduce((a, b) => a + b, 0);

        if (total === 0) {
            const parent = canvas.parentElement;
            if (parent) {
                parent.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--muted);font-size:0.85rem;">No issue data yet.</div>';
            }
            return;
        }

        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: ['Critical', 'Warning', 'Info', 'Pass'],
                datasets: [{
                    data: counts,
                    backgroundColor: [
                        this.colors.critical,
                        this.colors.warning,
                        this.colors.info,
                        this.colors.pass,
                    ],
                    borderWidth: 2,
                    borderColor: '#efe9de',
                    hoverOffset: 4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { family: this.fontFamily, size: 11 },
                            color: '#6c6a64',
                            padding: 12,
                            usePointStyle: true,
                            pointStyleWidth: 8,
                        },
                    },
                    tooltip: {
                        backgroundColor: '#181715',
                        bodyFont: { family: this.fontFamily, size: 12 },
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => {
                                const pct = total > 0 ? Math.round((ctx.parsed / total) * 100) : 0;
                                return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                            },
                        },
                    },
                },
            },
        });
    },

    /**
     * Auto-init charts from window.CHART_DATA.
     */
    init() {
        const chartData = window.CHART_DATA;
        if (!chartData) return;

        if (chartData.trend) {
            this.renderTrendChart('trendChart', chartData.trend);
        }

        if (chartData.severity) {
            this.renderSeverityChart('severityChart', chartData.severity);
        }
    },
};

// Auto-init on DOM ready
document.addEventListener('DOMContentLoaded', () => Charts.init());
