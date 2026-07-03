        </div><!-- /.v2-content -->
    </div><!-- /.v2-main -->
</div><!-- /.v2-layout -->

<!-- Toast Container -->
<div class="v2-toast-container" id="toastContainer"></div>

<!-- Global Audit Loading Modal -->
<div class="v2-modal-overlay" id="globalLoadingModal" style="display: none; justify-content: center; align-items: center; background: rgba(20,20,19,0.85); backdrop-filter: blur(4px); z-index: 9999;">
    <div class="v2-card text-center" style="max-width: 440px; width: 90%; padding: 36px 24px; border: 1px solid var(--border-dark); background: var(--surface-dark-elevated); color: var(--on-dark); border-radius: var(--r-xl); box-shadow: var(--shadow-lg);">
        <div class="v2-spinner mx-auto mb-4" style="width: 48px; height: 48px; border-width: 3.5px; border-color: var(--primary) transparent transparent transparent;"></div>
        
        <h4 style="margin: 0 0 8px; font-family: var(--font-body); font-weight: 600; color: var(--on-dark); font-size: 1.15rem;">Running Website Audit</h4>
        <p style="font-size: 0.85rem; color: var(--faint); margin-bottom: 24px;" id="loadingStatusText">Starting analysis...</p>
        
        <!-- Progress Bar -->
        <div style="background: rgba(255,255,255,0.08); height: 6px; border-radius: 3px; overflow: hidden; margin-bottom: 28px; width: 100%;">
            <div id="loadingProgressBar" style="width: 0%; height: 100%; background: var(--primary); transition: width 0.3s ease; border-radius: 3px;"></div>
        </div>

        <!-- Progress Steps -->
        <div style="text-align: left; font-size: 0.8rem; display: flex; flex-direction: column; gap: 10px; max-width: 280px; margin: 0 auto; color: var(--faint);">
            <div id="step-download" class="loading-step"><span class="step-bullet" style="display:inline-block;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.2);margin-right:10px;"></span>Downloading Website</div>
            <div id="step-html" class="loading-step"><span class="step-bullet" style="display:inline-block;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.2);margin-right:10px;"></span>Parsing HTML structure</div>
            <div id="step-seo" class="loading-step"><span class="step-bullet" style="display:inline-block;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.2);margin-right:10px;"></span>Running SEO check</div>
            <div id="step-geo" class="loading-step"><span class="step-bullet" style="display:inline-block;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.2);margin-right:10px;"></span>Running GEO (AI Search) check</div>
            <div id="step-sec" class="loading-step"><span class="step-bullet" style="display:inline-block;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.2);margin-right:10px;"></span>Checking security configurations</div>
            <div id="step-report" class="loading-step"><span class="step-bullet" style="display:inline-block;width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.2);margin-right:10px;"></span>Assembling final report</div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<script src="assets/js/charts.js?v=<?= filemtime(__DIR__ . '/../assets/js/charts.js') ?>"></script>
</body>
</html>
