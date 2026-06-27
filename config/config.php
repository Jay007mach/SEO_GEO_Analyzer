<?php
// ─── OptimAI Configuration ──────────────────────────────────────────────────
define('APP_NAME', 'OptimAI');
define('APP_VERSION', '1.0.0');
define('MAX_HTML_BYTES', 153600);      // 150KB parse limit
define('FETCH_TIMEOUT', 15);           // seconds per request
define('CONNECT_TIMEOUT', 5);          // seconds to connect
define('CRAWL_TIMEOUT', 8);            // for broken link sampling
define('MAX_SAMPLE_LINKS', 3);         // broken links to sample
define('USER_AGENT', 'OptimAIBot/1.0 (SEO+GEO Analyzer)');
