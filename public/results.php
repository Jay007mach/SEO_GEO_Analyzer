<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptimAI — Analysis Report</title>
    <meta name="description" content="Detailed SEO + GEO website analysis report with scores, grades, and actionable recommendations.">
    
    <!-- Editorial Typography: EB Garamond & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <a href="#main-report" class="skip-link">Skip to report</a>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg ed-navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <span class="brand-dot"></span> OptimAI
            </a>
            <div class="ms-auto">
                <a href="index.php" class="btn-secondary-ed" style="padding: 8px 16px; font-size: 0.8rem; border-color: var(--border);">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 4px; vertical-align: -2px;"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                    New Analysis
                </a>
            </div>
        </div>
    </nav>

    <main id="main-report">
        
        <!-- Top Section (Cream) -->
        <section class="section-cream pt-5 pb-5">
            <div class="container">
                
                <!-- Row 1: Page Info Bar -->
                <div class="info-bar mb-5" id="pageInfoBar">
                    <div class="info-bar-item">
                        <span class="info-bar-label">URL</span>
                        <a id="analyzedUrl" href="#" target="_blank" style="color: var(--text-heading); font-weight: 500; max-width: 380px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: inline-block; vertical-align: middle;">—</a>
                    </div>
                    <div class="info-bar-item">
                        <span class="info-bar-label">CMS</span>
                        <span class="cms-badge" id="cmsBadge">—</span>
                    </div>
                    <div class="info-bar-item">
                        <span class="info-bar-label">Response</span>
                        <span id="responseTime" class="fw-medium" style="font-size: 0.83rem;">—</span>
                    </div>
                    <div class="info-bar-item">
                        <span class="info-bar-label">Size</span>
                        <span id="pageSize" class="fw-medium" style="font-size: 0.83rem; color: var(--text-muted);">—</span>
                    </div>
                    <div class="info-bar-item ms-auto">
                        <span class="info-bar-label">Analyzed</span>
                        <span id="analyzedAt" style="font-size: 0.83rem; color: var(--text-muted);">—</span>
                    </div>
                </div>

                <!-- Row 2: Score Cards -->
                <div class="row g-4 mb-2">
                    
                    <!-- Overall Score (Larger, prominent) -->
                    <div class="col-lg-4 col-md-12">
                        <div class="card p-4 text-center h-100 d-flex flex-column justify-content-center border-0 shadow-sm" style="background: var(--bg-card);">
                            <div class="section-header" style="text-align: left;">Executive Summary</div>
                            <div class="score-ring-wrap mx-auto mb-3 mt-3">
                                <canvas id="chart-overall" width="110" height="110"></canvas>
                                <div class="score-overlay">
                                    <span class="score-number" id="score-overall-num">—</span>
                                    <span class="score-grade" id="score-overall-grade">—</span>
                                </div>
                            </div>
                            <div class="score-status" id="score-overall-status">—</div>
                        </div>
                    </div>

                    <!-- Category Scores -->
                    <div class="col-lg-8 col-md-12">
                        <div class="row g-3 h-100">
                            
                            <div class="col-sm-6 col-md-4">
                                <div class="card score-card p-3 text-center h-100 border-0 shadow-sm">
                                    <div class="section-header section-header-seo" style="text-align: left; margin-bottom: 12px; font-size: 0.65rem;">SEO</div>
                                    <div class="score-ring-wrap mx-auto mb-2" style="width:75px; height:75px;">
                                        <canvas id="chart-seo" width="75" height="75"></canvas>
                                        <div class="score-overlay">
                                            <span class="score-number" id="score-seo-num" style="font-size:1.4rem;">—</span>
                                            <span class="score-grade" id="score-seo-grade" style="font-size:0.6rem;">—</span>
                                        </div>
                                    </div>
                                    <div class="score-failed-count" id="score-seo-fails">—</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-md-4">
                                <div class="card score-card p-3 text-center h-100 border-0 shadow-sm">
                                    <div class="section-header section-header-geo" style="text-align: left; margin-bottom: 12px; font-size: 0.65rem;">GEO</div>
                                    <div class="score-ring-wrap mx-auto mb-2" style="width:75px; height:75px;">
                                        <canvas id="chart-geo" width="75" height="75"></canvas>
                                        <div class="score-overlay">
                                            <span class="score-number" id="score-geo-num" style="font-size:1.4rem;">—</span>
                                            <span class="score-grade" id="score-geo-grade" style="font-size:0.6rem;">—</span>
                                        </div>
                                    </div>
                                    <div class="score-failed-count" id="score-geo-fails">—</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-md-4">
                                <div class="card score-card p-3 text-center h-100 border-0 shadow-sm">
                                    <div class="section-header section-header-sec" style="text-align: left; margin-bottom: 12px; font-size: 0.65rem;">Security</div>
                                    <div class="score-ring-wrap mx-auto mb-2" style="width:75px; height:75px;">
                                        <canvas id="chart-security" width="75" height="75"></canvas>
                                        <div class="score-overlay">
                                            <span class="score-number" id="score-security-num" style="font-size:1.4rem;">—</span>
                                            <span class="score-grade" id="score-security-grade" style="font-size:0.6rem;">—</span>
                                        </div>
                                    </div>
                                    <div class="score-failed-count" id="score-security-fails">—</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-md-6">
                                <div class="card score-card p-3 text-center h-100 border-0 shadow-sm">
                                    <div class="section-header section-header-acc" style="text-align: left; margin-bottom: 12px; font-size: 0.65rem;">Accessibility</div>
                                    <div class="score-ring-wrap mx-auto mb-2" style="width:75px; height:75px;">
                                        <canvas id="chart-accessibility" width="75" height="75"></canvas>
                                        <div class="score-overlay">
                                            <span class="score-number" id="score-accessibility-num" style="font-size:1.4rem;">—</span>
                                            <span class="score-grade" id="score-accessibility-grade" style="font-size:0.6rem;">—</span>
                                        </div>
                                    </div>
                                    <div class="score-failed-count" id="score-accessibility-fails">—</div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-md-6">
                                <div class="card score-card p-3 text-center h-100 border-0 shadow-sm">
                                    <div class="section-header section-header-bp" style="text-align: left; margin-bottom: 12px; font-size: 0.65rem;">Best Practices</div>
                                    <div class="score-ring-wrap mx-auto mb-2" style="width:75px; height:75px;">
                                        <canvas id="chart-best_practices" width="75" height="75"></canvas>
                                        <div class="score-overlay">
                                            <span class="score-number" id="score-best_practices-num" style="font-size:1.4rem;">—</span>
                                            <span class="score-grade" id="score-best_practices-grade" style="font-size:0.6rem;">—</span>
                                        </div>
                                    </div>
                                    <div class="score-failed-count" id="score-best_practices-fails">—</div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- Main Report Area (Dark Panel) -->
        <section class="section-dark pt-5 pb-5">
            <div class="container">
                
                <h2 class="editorial-heading mb-4 text-light">Audit Findings</h2>

                <!-- Row 3: Issue Summary -->
                <div class="row g-3 mb-5" id="issueSummary">
                    <div class="col-6 col-md-3">
                        <div class="issue-card issue-card-critical card-dark border-0 shadow-sm">
                            <div class="issue-count" id="count-critical" style="color: var(--sev-critical);">0</div>
                            <div class="issue-label" style="color: var(--sev-critical);">Critical</div>
                            <div class="issue-sublabel">Fix immediately</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="issue-card issue-card-high card-dark border-0 shadow-sm">
                            <div class="issue-count" id="count-high" style="color: var(--sev-high);">0</div>
                            <div class="issue-label" style="color: var(--sev-high);">High</div>
                            <div class="issue-sublabel">Fix soon</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="issue-card issue-card-medium card-dark border-0 shadow-sm">
                            <div class="issue-count" id="count-medium" style="color: var(--sev-medium);">0</div>
                            <div class="issue-label" style="color: var(--sev-medium);">Medium</div>
                            <div class="issue-sublabel">Improve</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="issue-card issue-card-low card-dark border-0 shadow-sm">
                            <div class="issue-count" id="count-low" style="color: var(--sev-low);">0</div>
                            <div class="issue-label" style="color: var(--sev-low);">Low</div>
                            <div class="issue-sublabel">Optional</div>
                        </div>
                    </div>
                </div>

                <!-- Row 4: AI Crawler Access -->
                <div class="card card-dark mb-5 p-4 border-0 shadow-sm">
                    <div class="section-header section-header-geo mb-4" style="border-left-color: var(--clr-geo);">AI Crawler Access</div>

                    <div class="label-caps-dark mb-3">Primary AI Crawlers</div>
                    <div id="botsPrimaryContainer" class="row g-3 mb-4">
                        <!-- Filled by JS -->
                    </div>

                    <div class="bots-secondary-label">Secondary Crawlers</div>
                    <div id="botsSecondaryContainer" class="row g-2">
                        <!-- Filled by JS -->
                    </div>
                </div>

            </div>
        </section>

        <!-- Tabbed Audit Results (Cream) -->
        <section class="section-cream pt-5 pb-5">
            <div class="container">
                
                <h2 class="editorial-heading mb-4">Detailed Recommendations</h2>

                <div class="card p-0 mb-5 border-0 shadow-sm" style="background: var(--bg-card);">
                    <ul class="nav nav-tabs px-4 pt-3 border-bottom-0" id="auditTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-overview" data-bs-toggle="tab" data-bs-target="#pane-overview" type="button" role="tab" aria-selected="true">
                                Overview
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-seo" data-bs-toggle="tab" data-bs-target="#pane-seo" type="button" role="tab" aria-selected="false">
                                SEO <span class="tab-count" id="tabcount-seo">21</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-geo" data-bs-toggle="tab" data-bs-target="#pane-geo" type="button" role="tab" aria-selected="false">
                                GEO <span class="tab-count" id="tabcount-geo">14</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-security" data-bs-toggle="tab" data-bs-target="#pane-security" type="button" role="tab" aria-selected="false">
                                Security <span class="tab-count" id="tabcount-security">8</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-accessibility" data-bs-toggle="tab" data-bs-target="#pane-accessibility" type="button" role="tab" aria-selected="false">
                                Accessibility <span class="tab-count" id="tabcount-accessibility">3</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-best_practices" data-bs-toggle="tab" data-bs-target="#pane-best_practices" type="button" role="tab" aria-selected="false">
                                Best Practices <span class="tab-count" id="tabcount-best_practices">7</span>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content p-4 border-top" style="border-color: var(--border) !important;">
                        
                        <!-- Overview Tab -->
                        <div class="tab-pane fade show active" id="pane-overview" role="tabpanel" aria-labelledby="tab-overview">
                            
                            <div class="section-header mb-4">Prioritized Quick Wins</div>
                            <div id="quickWinsContainer" class="mb-5">
                                <!-- Filled by JS -->
                            </div>

                            <div class="section-header mb-4">Page Summary</div>
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless m-0">
                                    <tbody id="pageSummaryTable">
                                        <!-- Filled by JS -->
                                    </tbody>
                                </table>
                            </div>

                        </div>

                        <!-- SEO Tab -->
                        <div class="tab-pane fade" id="pane-seo" role="tabpanel" aria-labelledby="tab-seo">
                            <div class="audit-cards-container" id="tbody-seo">
                                <!-- Filled by JS (Cards replace table rows) -->
                            </div>
                        </div>

                        <!-- GEO Tab -->
                        <div class="tab-pane fade" id="pane-geo" role="tabpanel" aria-labelledby="tab-geo">
                            <div class="audit-cards-container" id="tbody-geo">
                                <!-- Filled by JS -->
                            </div>
                        </div>

                        <!-- Security Tab -->
                        <div class="tab-pane fade" id="pane-security" role="tabpanel" aria-labelledby="tab-security">
                            <div class="audit-cards-container" id="tbody-security">
                                <!-- Filled by JS -->
                            </div>
                        </div>

                        <!-- Accessibility Tab -->
                        <div class="tab-pane fade" id="pane-accessibility" role="tabpanel" aria-labelledby="tab-accessibility">
                            <div class="audit-cards-container" id="tbody-accessibility">
                                <!-- Filled by JS -->
                            </div>
                        </div>

                        <!-- Best Practices Tab -->
                        <div class="tab-pane fade" id="pane-best_practices" role="tabpanel" aria-labelledby="tab-best_practices">
                            <div class="audit-cards-container" id="tbody-best_practices">
                                <!-- Filled by JS -->
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Link Health Sample -->
                <div class="card p-4 border-0 shadow-sm" style="background: var(--bg-card);">
                    <div class="section-header mb-4">Link Health Sample</div>
                    <div class="table-responsive">
                        <table class="table table-sm m-0">
                            <thead>
                                <tr>
                                    <th style="color: var(--text-muted);">URL</th>
                                    <th style="width:120px; color: var(--text-muted);">HTTP Status</th>
                                    <th style="width:120px; color: var(--text-muted);">Health</th>
                                </tr>
                            </thead>
                            <tbody id="brokenLinksTable">
                                <!-- Filled by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="ed-footer">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div>
                <span class="brand-dot d-inline-block me-2" style="width:6px; height:6px;"></span>
                <span style="font-family:'EB Garamond',serif; font-size:1.1rem; color:var(--text-light);">OptimAI</span>
            </div>
            <div style="font-size: 0.8rem;">
                © 2026 OptimAI. Website SEO + GEO Analyzer.
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="assets/js/charts.js"></script>
    <script src="assets/js/app.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            renderReport();
        });
    </script>
</body>
</html>
