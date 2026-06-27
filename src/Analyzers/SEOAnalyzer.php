<?php
/*
--------------------------------------------------
SEO Analyzer — 21 Checks

Purpose:
Performs comprehensive SEO audit checks on
parsed page data, robots, and sitemap results.
--------------------------------------------------
*/

class SEOAnalyzer
{

    /**
     * Run all 21 SEO checks.
     *
     * @param array $parsed      Output of Parser::parse()
     * @param array $mainResult  Fetch result for the main page
     * @param array $robotsResult Output of RobotsAnalyzer::analyze()
     * @param array $sitemapResult Output of SitemapAnalyzer::analyze()
     * @return array Array of check objects
     */
    public function analyze($parsed, $mainResult, $robotsResult, $sitemapResult)
    {

        $checks = [];

        // 1. Meta Title Exists
        $checks[] = $this->checkMetaTitleExists($parsed);

        // 2. Title Length
        $checks[] = $this->checkTitleLength($parsed);

        // 3. Title Front-loaded
        $checks[] = $this->checkTitleFrontloaded($parsed);

        // 4. Meta Description
        $checks[] = $this->checkMetaDescription($parsed);

        // 5. Description Length
        $checks[] = $this->checkDescriptionLength($parsed);

        // 6. Description CTA
        $checks[] = $this->checkDescriptionCTA($parsed);

        // 7. Single H1
        $checks[] = $this->checkSingleH1($parsed);

        // 8. H1 Mirrors Title
        $checks[] = $this->checkH1MirrorsTitle($parsed);

        // 9. H2 Present
        $checks[] = $this->checkH2Present($parsed);

        // 10. Header Hierarchy
        $checks[] = $this->checkHeaderHierarchy($parsed);

        // 11. URL Structure
        $checks[] = $this->checkUrlStructure($mainResult);

        // 12. HTTPS/SSL
        $checks[] = $this->checkHttps($mainResult);

        // 13. Image Alt Text
        $checks[] = $this->checkImageAltText($parsed);

        // 14. WEBP Images
        $checks[] = $this->checkWebpImages($parsed);

        // 15. Canonical Tag
        $checks[] = $this->checkCanonicalTag($parsed);

        // 16. JSON-LD Schema
        $checks[] = $this->checkJsonLdSchema($parsed);

        // 17. Internal Links
        $checks[] = $this->checkInternalLinks($parsed);

        // 18. Word Count
        $checks[] = $this->checkWordCount($parsed);

        // 19. robots.txt Accessible
        $checks[] = $this->checkRobotsAccessible($robotsResult);

        // 20. sitemap.xml Accessible
        $checks[] = $this->checkSitemapAccessible($sitemapResult);

        // 21. Mobile Viewport
        $checks[] = $this->checkMobileViewport($parsed);

        return $checks;

    }

    private function makeSeverity($deduction)
    {
        if ($deduction >= 8)
            return 'critical';
        if ($deduction >= 5)
            return 'high';
        if ($deduction >= 3)
            return 'medium';
        return 'low';
    }

    private function checkMetaTitleExists($parsed)
    {
        $maxDed = 8;
        $title = $parsed['title'];

        if (!empty($title)) {
            return [
                'id' => 'meta_title_exists',
                'name' => 'Meta Title Exists',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Title found: '" . mb_substr($title, 0, 60) . "' (" . mb_strlen($title) . " chars)",
            ];
        }

        return [
            'id' => 'meta_title_exists',
            'name' => 'Meta Title Exists',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No <title> tag found',
        ];
    }

    private function checkTitleLength($parsed)
    {
        $maxDed = 5;
        $warnDed = 2;
        $title = $parsed['title'];
        $len = mb_strlen($title);

        if (empty($title)) {
            return [
                'id' => 'title_length',
                'name' => 'Title Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No title to measure',
            ];
        }

        if ($len >= 50 && $len <= 60) {
            return [
                'id' => 'title_length',
                'name' => 'Title Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Title is $len chars — ideal range (50–60)",
            ];
        }

        if (($len >= 40 && $len < 50) || ($len > 60 && $len <= 70)) {
            return [
                'id' => 'title_length',
                'name' => 'Title Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($warnDed),
                'status' => 'warning',
                'deduction' => $warnDed,
                'detail' => "Title is $len chars — close to ideal (50–60), but could be optimized",
            ];
        }

        return [
            'id' => 'title_length',
            'name' => 'Title Length',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "Title is $len chars — outside ideal range (50–60)",
        ];
    }

    private function checkTitleFrontloaded($parsed)
    {
        $maxDed = 4;
        $title = $parsed['title'];

        if (empty($title)) {
            return [
                'id' => 'title_frontloaded',
                'name' => 'Title Front-loaded',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No title to check',
            ];
        }

        $stopwords = ['the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'is', 'it', 'by', 'with'];
        $words = preg_split('/\s+/', strtolower($title), -1, PREG_SPLIT_NO_EMPTY);
        $first3 = array_slice($words, 0, 3);

        $hasKeyword = false;
        foreach ($first3 as $word) {
            $word = preg_replace('/[^a-z0-9]/', '', $word);
            if (!empty($word) && !in_array($word, $stopwords)) {
                $hasKeyword = true;
                break;
            }
        }

        if ($hasKeyword) {
            return [
                'id' => 'title_frontloaded',
                'name' => 'Title Front-loaded',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Non-stopword keyword found in first 3 words of title',
            ];
        }

        return [
            'id' => 'title_frontloaded',
            'name' => 'Title Front-loaded',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'First 3 words of title are all stopwords — front-load with a keyword',
        ];
    }

    private function checkMetaDescription($parsed)
    {
        $maxDed = 6;

        if (!empty($parsed['description'])) {
            return [
                'id' => 'meta_description',
                'name' => 'Meta Description',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Description found (" . mb_strlen($parsed['description']) . " chars)",
            ];
        }

        return [
            'id' => 'meta_description',
            'name' => 'Meta Description',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No meta description tag found',
        ];
    }

    private function checkDescriptionLength($parsed)
    {
        $maxDed = 5;
        $warnDed = 2;
        $desc = $parsed['description'];
        $len = mb_strlen($desc);

        if (empty($desc)) {
            return [
                'id' => 'description_length',
                'name' => 'Description Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No description to measure',
            ];
        }

        if ($len >= 150 && $len <= 160) {
            return [
                'id' => 'description_length',
                'name' => 'Description Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Description is $len chars — ideal range (150–160)",
            ];
        }

        if (($len >= 130 && $len < 150) || ($len > 160 && $len <= 180)) {
            return [
                'id' => 'description_length',
                'name' => 'Description Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($warnDed),
                'status' => 'warning',
                'deduction' => $warnDed,
                'detail' => "Description is $len chars — close to ideal (150–160)",
            ];
        }

        return [
            'id' => 'description_length',
            'name' => 'Description Length',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "Description is $len chars — outside ideal range (150–160)",
        ];
    }

    private function checkDescriptionCTA($parsed)
    {
        $maxDed = 3;

        if (empty($parsed['description'])) {
            return [
                'id' => 'description_cta',
                'name' => 'Action-Oriented Description',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No description found',
            ];
        }

        if ($parsed['has_cta_words']) {
            return [
                'id' => 'description_cta',
                'name' => 'Action-Oriented Description',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Description contains action-oriented words (get/learn/start/find/try/discover)',
            ];
        }

        return [
            'id' => 'description_cta',
            'name' => 'Action-Oriented Description',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Description lacks action-oriented words — add get/learn/start/find/try/discover',
        ];
    }

    private function checkSingleH1($parsed)
    {
        $maxDed = 8;
        $warnDed = 4;
        $h1Count = count($parsed['h1_tags']);

        if ($h1Count === 1) {
            return [
                'id' => 'single_h1',
                'name' => 'Single H1 Tag',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Exactly 1 H1 tag found: '" . mb_substr($parsed['h1_tags'][0], 0, 60) . "'",
            ];
        }

        if ($h1Count === 0) {
            return [
                'id' => 'single_h1',
                'name' => 'Single H1 Tag',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No H1 tag found — every page should have exactly one H1',
            ];
        }

        return [
            'id' => 'single_h1',
            'name' => 'Single H1 Tag',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($warnDed),
            'status' => 'warning',
            'deduction' => $warnDed,
            'detail' => "$h1Count H1 tags found — ideally use only one H1 per page",
        ];
    }

    private function checkH1MirrorsTitle($parsed)
    {
        $maxDed = 5;

        if (empty($parsed['title']) || empty($parsed['h1_tags'])) {
            return [
                'id' => 'h1_mirrors_title',
                'name' => 'H1 Mirrors Title',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'Missing title or H1 — cannot compare',
            ];
        }

        $titleWords = array_map('strtolower', preg_split('/\s+/', $parsed['title'], -1, PREG_SPLIT_NO_EMPTY));
        $h1Words = array_map('strtolower', preg_split('/\s+/', $parsed['h1_tags'][0], -1, PREG_SPLIT_NO_EMPTY));

        if (empty($titleWords) || empty($h1Words)) {
            return [
                'id' => 'h1_mirrors_title',
                'name' => 'H1 Mirrors Title',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'Title or H1 is empty',
            ];
        }

        $overlap = array_intersect($titleWords, $h1Words);
        $overlapPct = count($overlap) / max(count($titleWords), 1) * 100;

        if ($overlapPct > 60) {
            return [
                'id' => 'h1_mirrors_title',
                'name' => 'H1 Mirrors Title',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => round($overlapPct) . '% word overlap between H1 and title',
            ];
        }

        return [
            'id' => 'h1_mirrors_title',
            'name' => 'H1 Mirrors Title',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Only ' . round($overlapPct) . '% word overlap between H1 and title (need >60%)',
        ];
    }

    private function checkH2Present($parsed)
    {
        $maxDed = 5;

        if (count($parsed['h2_tags']) >= 1) {
            return [
                'id' => 'h2_present',
                'name' => 'H2 Tags Present',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => count($parsed['h2_tags']) . ' H2 tag(s) found',
            ];
        }

        return [
            'id' => 'h2_present',
            'name' => 'H2 Tags Present',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No H2 tags found — use H2 tags to structure content',
        ];
    }

    private function checkHeaderHierarchy($parsed)
    {
        $maxDed = 4;
        $order = $parsed['heading_order'];

        if (empty($order)) {
            return [
                'id' => 'header_hierarchy',
                'name' => 'Header Hierarchy',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'warning',
                'deduction' => $maxDed,
                'detail' => 'No headings found to check hierarchy',
            ];
        }

        $levels = array_column($order, 'level');
        $skipped = false;

        for ($i = 1; $i < count($levels); $i++) {
            if ($levels[$i] > $levels[$i - 1] + 1) {
                $skipped = true;
                break;
            }
        }

        if (!$skipped) {
            return [
                'id' => 'header_hierarchy',
                'name' => 'Header Hierarchy',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Heading hierarchy is correct — no levels skipped',
            ];
        }

        return [
            'id' => 'header_hierarchy',
            'name' => 'Header Hierarchy',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'warning',
            'deduction' => $maxDed,
            'detail' => 'Heading level skipped (e.g., H1→H3 without H2)',
        ];
    }

    private function checkUrlStructure($mainResult)
    {
        $maxDed = 5;
        $url = $mainResult['final_url'];
        $path = parse_url($url, PHP_URL_PATH) ?: '';

        // Check for random alphanumeric segments of 6+ chars
        if (preg_match('/[a-z0-9]{6,}/i', basename($path), $matches)) {
            // Check if it's truly random (has mix of digits and letters)
            $seg = $matches[0];
            $hasDigit = preg_match('/\d/', $seg);
            $hasAlpha = preg_match('/[a-zA-Z]/', $seg);

            if ($hasDigit && $hasAlpha) {
                return [
                    'id' => 'url_structure',
                    'name' => 'URL Structure',
                    'category' => 'SEO',
                    'severity' => $this->makeSeverity($maxDed),
                    'status' => 'fail',
                    'deduction' => $maxDed,
                    'detail' => "URL contains random alphanumeric segment: '$seg'",
                ];
            }
        }

        return [
            'id' => 'url_structure',
            'name' => 'URL Structure',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'pass',
            'deduction' => 0,
            'detail' => 'URL structure is clean and readable',
        ];
    }

    private function checkHttps($mainResult)
    {
        $maxDed = 10;
        $url = $mainResult['final_url'];

        if (strpos($url, 'https://') === 0) {
            return [
                'id' => 'https_ssl',
                'name' => 'HTTPS / SSL',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Site is served over HTTPS',
            ];
        }

        return [
            'id' => 'https_ssl',
            'name' => 'HTTPS / SSL',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Site is not served over HTTPS — SSL certificate needed',
        ];
    }

    private function checkImageAltText($parsed)
    {
        $maxDed = 5;
        $warnDed = 3;

        if ($parsed['image_count'] === 0) {
            return [
                'id' => 'image_alt_text',
                'name' => 'Image Alt Coverage',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'No images found on page',
            ];
        }

        $pct = ($parsed['images_with_alt'] / $parsed['image_count']) * 100;

        if ($pct > 80) {
            return [
                'id' => 'image_alt_text',
                'name' => 'Image Alt Coverage',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => round($pct) . '% of images have alt text (' . $parsed['images_with_alt'] . '/' . $parsed['image_count'] . ')',
            ];
        }

        if ($pct >= 60) {
            return [
                'id' => 'image_alt_text',
                'name' => 'Image Alt Coverage',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($warnDed),
                'status' => 'warning',
                'deduction' => $warnDed,
                'detail' => round($pct) . '% of images have alt text — aim for >80%',
            ];
        }

        return [
            'id' => 'image_alt_text',
            'name' => 'Image Alt Coverage',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Only ' . round($pct) . '% of images have alt text — need >80%',
        ];
    }

    private function checkWebpImages($parsed)
    {
        $maxDed = 3;

        if ($parsed['image_count'] === 0) {
            return [
                'id' => 'webp_images',
                'name' => 'WEBP Images',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'No images on page',
            ];
        }

        if ($parsed['webp_count'] > 0) {
            return [
                'id' => 'webp_images',
                'name' => 'WEBP Images',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => $parsed['webp_count'] . ' WEBP image(s) detected',
            ];
        }

        return [
            'id' => 'webp_images',
            'name' => 'WEBP Images',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No WEBP images found — consider converting to WEBP for better performance',
        ];
    }

    private function checkCanonicalTag($parsed)
    {
        $maxDed = 5;

        if ($parsed['canonical'] !== null && !empty($parsed['canonical'])) {
            return [
                'id' => 'canonical_tag',
                'name' => 'Canonical Tag',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Canonical URL set: " . mb_substr($parsed['canonical'], 0, 80),
            ];
        }

        return [
            'id' => 'canonical_tag',
            'name' => 'Canonical Tag',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No canonical tag found — add <link rel="canonical"> to prevent duplicate content',
        ];
    }

    private function checkJsonLdSchema($parsed)
    {
        $maxDed = 7;

        if (!empty($parsed['json_ld'])) {
            $types = implode(', ', $parsed['schema_types']);
            return [
                'id' => 'json_ld_schema',
                'name' => 'JSON-LD Schema',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'JSON-LD schema found. Types: ' . ($types ?: 'unspecified'),
            ];
        }

        return [
            'id' => 'json_ld_schema',
            'name' => 'JSON-LD Schema',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No JSON-LD structured data found — add schema markup',
        ];
    }

    private function checkInternalLinks($parsed)
    {
        $maxDed = 4;
        $count = count($parsed['internal_links']);

        if ($count >= 3) {
            return [
                'id' => 'internal_links',
                'name' => 'Internal Links',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "$count internal links found",
            ];
        }

        return [
            'id' => 'internal_links',
            'name' => 'Internal Links',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "Only $count internal link(s) found — aim for at least 3",
        ];
    }

    private function checkWordCount($parsed)
    {
        $maxDed = 5;

        if ($parsed['word_count'] >= 300) {
            return [
                'id' => 'word_count',
                'name' => 'Word Count',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => $parsed['word_count'] . ' words — adequate content length',
            ];
        }

        return [
            'id' => 'word_count',
            'name' => 'Word Count',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => $parsed['word_count'] . ' words — aim for at least 300',
        ];
    }

    private function checkRobotsAccessible($robotsResult)
    {
        $maxDed = 5;

        if ($robotsResult['status'] == 200) {
            return [
                'id' => 'robots_accessible',
                'name' => 'robots.txt Accessible',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'robots.txt is accessible (HTTP 200)',
            ];
        }

        return [
            'id' => 'robots_accessible',
            'name' => 'robots.txt Accessible',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'robots.txt returned HTTP ' . $robotsResult['status'],
        ];
    }

    private function checkSitemapAccessible($sitemapResult)
    {
        $maxDed = 5;

        if ($sitemapResult['status'] == 200) {
            return [
                'id' => 'sitemap_accessible',
                'name' => 'sitemap.xml Accessible',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'sitemap.xml is accessible (HTTP 200)',
            ];
        }

        return [
            'id' => 'sitemap_accessible',
            'name' => 'sitemap.xml Accessible',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'sitemap.xml returned HTTP ' . $sitemapResult['status'],
        ];
    }

    private function checkMobileViewport($parsed)
    {
        $maxDed = 4;

        if ($parsed['viewport']) {
            return [
                'id' => 'mobile_viewport',
                'name' => 'Mobile Viewport',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Mobile viewport meta tag is set',
            ];
        }

        return [
            'id' => 'mobile_viewport',
            'name' => 'Mobile Viewport',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No viewport meta tag — add <meta name="viewport" content="width=device-width, initial-scale=1">',
        ];
    }

}
