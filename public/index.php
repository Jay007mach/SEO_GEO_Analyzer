<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OptimAI — Website SEO + GEO Analyzer</title>
    <meta name="description" content="Understand how AI sees your website. Analyze across 53 checks in SEO, GEO, Security, Accessibility and Best Practices.">
    
    <!-- Editorial Typography: EB Garamond & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <a href="#main-content" class="skip-link">Skip to main content</a>

    <!-- Section 1: Navbar -->
    <nav class="navbar navbar-expand-lg ed-navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <span class="brand-dot"></span> OptimAI
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Toggle navigation">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php" style="color: var(--text-heading);">Analyzer</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#why-geo">Why GEO?</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#how-it-works">How It Works</a>
                    </li>
                    <li class="nav-item ms-lg-3 mt-3 mt-lg-0">
                        <a href="#analyze-section" class="btn-primary-ed" style="padding: 10px 20px; font-size: 0.8rem;">Run Audit</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main id="main-content">

        <!-- Section 2: Hero -->
        <section class="hero-section">
            <div class="container">
                <div class="row align-items-center g-5">
                    <div class="col-lg-6">
                        <span class="hero-eyebrow">Enterprise SEO + GEO Audit</span>
                        <h1 class="display-hero mb-4">
                            Understand how AI sees your website.
                        </h1>
                        <p class="subtitle mb-5" style="max-width: 480px;">
                            Search engines are evolving into generative engines. Run 53 checks across traditional SEO and modern AI visibility to ensure your content is discoverable by LLMs.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="#analyze-section" class="btn-primary-ed">
                                Analyze Your Website
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                            </a>
                            <a href="#sample-report" class="btn-secondary-ed">
                                View Sample Report
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-6 d-none d-lg-block">
                        <div class="hero-preview-card shadow-lg">
                            <div class="label-caps-dark mb-4">Live Audit Preview</div>
                            <div class="d-flex align-items-end gap-4 mb-4">
                                <div>
                                    <div class="hero-preview-score">87</div>
                                    <div class="hero-preview-grade">Score: Good</div>
                                </div>
                                <div class="flex-grow-1 pb-2">
                                    <div class="d-flex justify-content-between text-light-muted" style="font-size:0.75rem;">
                                        <span>Readiness</span>
                                        <span>87%</span>
                                    </div>
                                    <div class="hero-preview-bar">
                                        <div class="hero-preview-bar-fill" style="width: 87%; background: var(--clr-acc);"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-column gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge" style="background: rgba(217,119,86,0.15); color: #D97756;">SEO</span>
                                    <span style="font-size: 0.85rem;">21 checks passed</span>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge" style="background: rgba(139,115,85,0.15); color: #8B7355;">GEO</span>
                                    <span style="font-size: 0.85rem;">llms.txt detected</span>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge" style="background: rgba(196,85,58,0.15); color: #C4553A;">SEC</span>
                                    <span style="font-size: 0.85rem;">Strict-Transport missing</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 3: Trusted By -->
        <section class="py-4 border-bottom" style="background: var(--bg-card); border-color: var(--border) !important;">
            <div class="container text-center">
                <div class="d-flex flex-wrap justify-content-center align-items-center gap-4 gap-md-5">
                    <span class="trusted-label">Trusted by teams at</span>
                    <span class="trusted-name">Startups</span>
                    <span class="trusted-name">Agencies</span>
                    <span class="trusted-name">SaaS</span>
                    <span class="trusted-name">Enterprise</span>
                    <span class="trusted-name">Freelancers</span>
                </div>
            </div>
        </section>

        <!-- Section 4: Why GEO Matters (Dark Panel) -->
        <section id="why-geo" class="section-dark">
            <div class="container">
                <div class="row justify-content-between align-items-center">
                    <div class="col-lg-5 mb-5 mb-lg-0">
                        <span class="label-caps-dark d-block mb-3">The Shift in Search</span>
                        <h2 class="display-hero-dark mb-4">Search is no longer just search.</h2>
                        <p class="subtitle-dark mb-0">
                            Users are asking ChatGPT, Claude, and Google AI Overview for answers instead of clicking through ten blue links. If your website isn't optimized for Large Language Models (LLMs), you are invisible to the next generation of search.
                        </p>
                    </div>
                    <div class="col-lg-6">
                        <div class="row g-4">
                            <div class="col-sm-6">
                                <div class="card-dark p-4 border rounded-3 h-100">
                                    <div class="display-hero-dark mb-2" style="color: var(--clr-primary);">40%+</div>
                                    <p class="mb-0" style="font-size:0.85rem; color: var(--text-light-muted);">Of complex queries now surface AI-generated answers directly.</p>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="card-dark p-4 border rounded-3 h-100">
                                    <div class="display-hero-dark mb-2" style="color: var(--clr-geo);">12+</div>
                                    <p class="mb-0" style="font-size:0.85rem; color: var(--text-light-muted);">Major AI crawlers actively indexing the web right now.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 5: SEO vs GEO Comparison -->
        <section class="section-cream">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="mb-3">A dual-engine approach.</h2>
                    <p class="subtitle mx-auto" style="max-width: 600px;">OptimAI bridges the gap between traditional search engine optimization and generative engine optimization.</p>
                </div>
                <div class="row g-4 justify-content-center">
                    <div class="col-md-6 col-lg-5">
                        <div class="compare-card">
                            <h3 class="compare-card-title">Traditional SEO</h3>
                            <p class="subtitle" style="font-size:0.85rem; margin-bottom: 24px;">Optimizing for Google's legacy algorithm.</p>
                            <ul class="compare-list">
                                <li><div class="compare-bullet" style="background:var(--clr-seo);"></div> Keyword density & placement</li>
                                <li><div class="compare-bullet" style="background:var(--clr-seo);"></div> Meta titles & descriptions</li>
                                <li><div class="compare-bullet" style="background:var(--clr-seo);"></div> Backlink profiles</li>
                                <li><div class="compare-bullet" style="background:var(--clr-seo);"></div> Core Web Vitals</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-5">
                        <div class="compare-card" style="border-color: var(--clr-geo); box-shadow: 0 8px 32px rgba(139,115,85,0.06);">
                            <h3 class="compare-card-title">Generative AI (GEO)</h3>
                            <p class="subtitle" style="font-size:0.85rem; margin-bottom: 24px;">Optimizing for LLM comprehension & citation.</p>
                            <ul class="compare-list">
                                <li><div class="compare-bullet" style="background:var(--clr-geo);"></div> Semantic depth & context</li>
                                <li><div class="compare-bullet" style="background:var(--clr-geo);"></div> llms.txt & AI crawler access</li>
                                <li><div class="compare-bullet" style="background:var(--clr-geo);"></div> Entity relationships (Schema)</li>
                                <li><div class="compare-bullet" style="background:var(--clr-geo);"></div> Clear assertions & statistics</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 6: Feature Grid -->
        <section class="section-beige border-top border-bottom" style="border-color: var(--border) !important;">
            <div class="container">
                <h2 class="text-center mb-5">53 checks. 5 dimensions.</h2>
                <div class="row g-4">
                    
                    <div class="col-md-6 col-lg-4">
                        <div class="feature-card-ed">
                            <div class="feature-icon-wrap" style="background: rgba(217,119,86,0.1); color: var(--clr-seo);">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                            </div>
                            <div class="feature-count-ed" style="color: var(--clr-seo);">21</div>
                            <h4 class="feature-title-ed">SEO Audits</h4>
                            <p class="feature-desc-ed">Comprehensive checks covering meta tags, headings, canonicals, schema markup, and image optimization.</p>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="feature-card-ed">
                            <div class="feature-icon-wrap" style="background: rgba(139,115,85,0.1); color: var(--clr-geo);">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a10 10 0 1 0 10 10"/><path d="M12 2v10l4.5 4.5"/><path d="M22 12h-4"/><path d="M20 6l-2 2"/></svg>
                            </div>
                            <div class="feature-count-ed" style="color: var(--clr-geo);">14</div>
                            <h4 class="feature-title-ed">GEO Visibility</h4>
                            <p class="feature-desc-ed">Validates AI crawler access, llms.txt endpoints, deep semantics, FAQ presence, and authoritative metadata.</p>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="feature-card-ed">
                            <div class="feature-icon-wrap" style="background: rgba(196,85,58,0.1); color: var(--clr-sec);">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </div>
                            <div class="feature-count-ed" style="color: var(--clr-sec);">8</div>
                            <h4 class="feature-title-ed">Security Headers</h4>
                            <p class="feature-desc-ed">Analyzes HSTS, CSP, X-Frame-Options, and other critical headers that protect users and build trust.</p>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="feature-card-ed">
                            <div class="feature-icon-wrap" style="background: rgba(91,140,90,0.1); color: var(--clr-acc);">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M7 20.662V19a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v1.662"/></svg>
                            </div>
                            <div class="feature-count-ed" style="color: var(--clr-acc);">3</div>
                            <h4 class="feature-title-ed">Accessibility (a11y)</h4>
                            <p class="feature-desc-ed">Checks foundational WCAG compliance elements like language declarations, ARIA roles, and scalable viewports.</p>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="feature-card-ed">
                            <div class="feature-icon-wrap" style="background: rgba(154,123,79,0.1); color: var(--clr-bp);">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </div>
                            <div class="feature-count-ed" style="color: var(--clr-bp);">7</div>
                            <h4 class="feature-title-ed">Best Practices</h4>
                            <p class="feature-desc-ed">Verifies modern web standards, HTTPS enforcement, doctype declarations, and console error absence.</p>
                        </div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        <div class="feature-card-ed">
                            <div class="feature-icon-wrap" style="background: rgba(120,113,108,0.1); color: var(--text-muted);">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                            </div>
                            <div class="feature-count-ed" style="color: var(--text-muted);">10</div>
                            <h4 class="feature-title-ed">Link Health Sample</h4>
                            <p class="feature-desc-ed">Crawls and samples internal links to detect 404s, redirects, and broken paths that hurt crawl budgets.</p>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Section 7: How It Works (Dark Panel) -->
        <section id="how-it-works" class="section-dark">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-5 mb-5 mb-lg-0">
                        <span class="label-caps-dark d-block mb-3">Architecture</span>
                        <h2 class="display-hero-dark mb-4">How the analyzer works.</h2>
                        <p class="subtitle-dark mb-4">
                            OptimAI uses parallel processing to fetch your page, robots.txt, sitemap, and llms.txt simultaneously, returning a comprehensive editorial report in seconds.
                        </p>
                        <a href="#analyze-section" class="btn-primary-ed">Try It Now</a>
                    </div>
                    <div class="col-lg-6 offset-lg-1">
                        
                        <div class="timeline-step">
                            <div class="timeline-number">1</div>
                            <div class="timeline-line"></div>
                            <div class="timeline-content mt-2">
                                <h4>Submit URL</h4>
                                <p>Enter any valid web address. We resolve redirects and establish the base domain.</p>
                            </div>
                        </div>

                        <div class="timeline-step">
                            <div class="timeline-number">2</div>
                            <div class="timeline-line"></div>
                            <div class="timeline-content mt-2">
                                <h4>Parallel Fetch</h4>
                                <p>We concurrently request the HTML body, HTTP headers, robots.txt, sitemap.xml, and LLM endpoints to minimize wait time.</p>
                            </div>
                        </div>

                        <div class="timeline-step">
                            <div class="timeline-number">3</div>
                            <div class="timeline-line"></div>
                            <div class="timeline-content mt-2">
                                <h4>53-Point Audit</h4>
                                <p>Our engine parses the DOM and headers, running strict, deduction-based scoring across 5 key dimensions.</p>
                            </div>
                        </div>

                        <div class="timeline-step">
                            <div class="timeline-number">4</div>
                            <div class="timeline-content mt-2">
                                <h4>Editorial Report</h4>
                                <p>Receive a highly readable, card-based report with prioritized quick wins, severity tags, and clear impact metrics.</p>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </section>

        <!-- Section 8: Categories Analyzed (Cream) -->
        <section class="section-cream">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="mb-3">Deep analysis across the stack.</h2>
                    <p class="subtitle mx-auto" style="max-width: 500px;">Every check is categorized, weighted by severity, and explained in plain language.</p>
                </div>
                
                <div class="row g-4">
                    <div class="col-lg-4 col-md-6">
                        <div class="category-card-ed" style="border-top-color: var(--clr-seo);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h4 class="m-0" style="font-family:'Inter',sans-serif; font-size:1.05rem; font-weight:600;">SEO</h4>
                                <span class="badge rounded-pill" style="background:var(--bg-canvas); border:1px solid var(--border); color:var(--text-muted); font-weight:500;">21 Checks</span>
                            </div>
                            <ul class="category-check-list">
                                <li>Meta Title & Description length</li>
                                <li>H1-H6 Hierarchy validation</li>
                                <li>Image ALT text presence</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="category-card-ed" style="border-top-color: var(--clr-geo);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h4 class="m-0" style="font-family:'Inter',sans-serif; font-size:1.05rem; font-weight:600;">GEO</h4>
                                <span class="badge rounded-pill" style="background:var(--bg-canvas); border:1px solid var(--border); color:var(--text-muted); font-weight:500;">14 Checks</span>
                            </div>
                            <ul class="category-check-list">
                                <li>AI Bot robots.txt rules</li>
                                <li>llms.txt standard support</li>
                                <li>Semantic depth & FAQ usage</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="category-card-ed" style="border-top-color: var(--clr-sec);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h4 class="m-0" style="font-family:'Inter',sans-serif; font-size:1.05rem; font-weight:600;">Security</h4>
                                <span class="badge rounded-pill" style="background:var(--bg-canvas); border:1px solid var(--border); color:var(--text-muted); font-weight:500;">8 Checks</span>
                            </div>
                            <ul class="category-check-list">
                                <li>Strict-Transport-Security</li>
                                <li>Content-Security-Policy</li>
                                <li>X-Frame-Options</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section 9: URL Input / CTA (Dark Panel) -->
        <section id="analyze-section" class="section-dark border-top" style="border-color: var(--border-dark) !important;">
            <div class="container text-center">
                <h2 class="display-hero-dark mb-4">Ready to see your score?</h2>
                <p class="subtitle-dark mb-5 mx-auto" style="max-width: 500px;">Enter your URL below to generate a comprehensive, editorial-grade audit of your website.</p>
                
                <!-- THE ANALYZER FORM (Must keep IDs for app.js) -->
                <div class="url-input-wrap">
                    <form id="analyzeForm" onsubmit="return false;">
                        <div class="url-input-group">
                            <span class="url-input-prefix" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                                </svg>
                            </span>
                            <input
                                type="url"
                                class="form-control"
                                id="urlInput"
                                placeholder="https://yourwebsite.com"
                                required
                                autocomplete="url"
                                aria-label="Website URL to analyze"
                            >
                            <button
                                class="url-submit-btn"
                                type="submit"
                                id="analyzeBtn"
                                onclick="submitAnalysis()"
                            >
                                Run Audit
                            </button>
                        </div>
                    </form>
                    <div id="errorAlert" class="error-alert d-none" role="alert" aria-live="assertive"></div>
                </div>

            </div>
        </section>

        <!-- Section 10: FAQ (Cream) -->
        <section class="section-cream">
            <div class="container" style="max-width: 800px;">
                <h2 class="text-center mb-5">Frequently Asked Questions</h2>
                
                <div class="accordion" id="faqAccordion">
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="headingOne">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
                                What is GEO?
                            </button>
                        </h3>
                        <div id="collapseOne" class="accordion-collapse collapse" aria-labelledby="headingOne" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                GEO stands for Generative Engine Optimization. While traditional SEO optimizes for search engines like Google to rank links, GEO optimizes content so that Large Language Models (LLMs) like ChatGPT, Claude, and Perplexity can understand, synthesize, and cite your website in their generative answers.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="headingTwo">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                Why do I need both SEO and GEO?
                            </button>
                        </h3>
                        <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                The search landscape is fragmented. Many users still rely on traditional search bars, while a growing percentage use AI assistants. You need traditional SEO to capture legacy search traffic, and GEO to ensure you are included in AI-generated summaries. OptimAI evaluates your readiness for both paradigms simultaneously.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="headingThree">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                Does this tool store my data?
                            </button>
                        </h3>
                        <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                No. The audit is performed in real-time. The analyzer fetches the URL, processes the DOM and headers, calculates the scores, and returns the JSON payload. We do not store your HTML, results, or URL history on our servers.
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>

    </main>

    <!-- Section 11: Footer -->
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

    <!-- Section 12: Loading Overlay — Editorial Theme (Must keep IDs) -->
    <div class="loading-overlay" id="loadingOverlay" role="dialog" aria-modal="true" aria-labelledby="loadingTitle">
        <div style="text-align: left; width: 300px;">
            <div class="loading-title" id="loadingTitle">Compiling Audit</div>
            <div class="loading-subtitle">This comprehensive scan takes 10–20 seconds.</div>
            <ul class="loading-steps" id="loadingSteps" aria-live="polite">
                <li class="loading-step" id="lstep-0">
                    <span class="step-dot"></span>
                    <span>Resolving URL & fetching DOM</span>
                </li>
                <li class="loading-step" id="lstep-1">
                    <span class="step-dot"></span>
                    <span>Running legacy SEO checks</span>
                </li>
                <li class="loading-step" id="lstep-2">
                    <span class="step-dot"></span>
                    <span>Evaluating LLM visibility (GEO)</span>
                </li>
                <li class="loading-step" id="lstep-3">
                    <span class="step-dot"></span>
                    <span>Analyzing security headers</span>
                </li>
                <li class="loading-step" id="lstep-4">
                    <span class="step-dot"></span>
                    <span>Generating editorial report</span>
                </li>
            </ul>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
