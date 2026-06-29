<?php
declare(strict_types=1);

namespace OptimAI\Services;

use OptimAI\Repositories\AuditRepository;

/**
 * RecommendationEngine
 * Analyzes audit results and generates actionable recommendations with fix instructions + score impact.
 */
class RecommendationEngine
{
    private AuditRepository $auditRepo;

    /**
     * Known fix mappings: check_name_slug → recommendation data.
     * Each entry provides a specific, actionable fix.
     */
    private array $fixDatabase = [
        // SEO
        'meta_title' => [
            'category'    => 'seo',
            'title'       => 'Add or optimize meta title',
            'description' => 'The page is missing a meta title or it is outside the recommended 30-60 character range. Search engines use this as the primary ranking signal for relevance.',
            'suggested_fix' => 'Add a <title> tag inside <head> with 30-60 characters that include your primary keyword naturally. Example: "<title>Your Brand — Primary Keyword | Secondary Keyword</title>"',
            'estimated_score_increase' => 5,
            'effort' => 'easy',
        ],
        'meta_description' => [
            'category'    => 'seo',
            'title'       => 'Add or optimize meta description',
            'description' => 'The meta description is missing or outside the 120-160 character range. This snippet appears in search results and directly impacts click-through rate.',
            'suggested_fix' => 'Add <meta name="description" content="..."> with 120-160 characters. Include a call-to-action and your primary keyword. Make it compelling — this is your ad copy in search results.',
            'estimated_score_increase' => 5,
            'effort' => 'easy',
        ],
        'h1_tag' => [
            'category'    => 'seo',
            'title'       => 'Add or optimize H1 tags',
            'description' => 'The page lacks a single, clear H1 tag. A page should have exactly one H1 tag to represent the main content topic.',
            'suggested_fix' => 'Ensure the page has exactly one H1 tag. Place it at the top of the body copy and include your main keyword.',
            'estimated_score_increase' => 5,
            'effort' => 'easy',
        ],
        'h2_tags' => [
            'category'    => 'seo',
            'title'       => 'Structure content with H2 subheadings',
            'description' => 'Missing H2 tags. Subheadings help break up blocks of text and let search engines index sections separately.',
            'suggested_fix' => 'Break up long text sections with H2 tags that introduce subsections. Include semantic synonyms of your keywords.',
            'estimated_score_increase' => 3,
            'effort' => 'easy',
        ],
        'image_alt' => [
            'category'    => 'seo',
            'title'       => 'Add alt attributes to images',
            'description' => 'One or more images are missing alt attributes. Search engines cannot "see" images and rely on alt text for context.',
            'suggested_fix' => 'Add descriptive alt="your keyword or description" to every <img> tag. If an image is purely decorative, use empty alt="".',
            'estimated_score_increase' => 4,
            'effort' => 'easy',
        ],
        'canonical' => [
            'category'    => 'seo',
            'title'       => 'Specify canonical URL link',
            'description' => 'No canonical link found. Without it, search engines may index duplicate page variants under different URLs.',
            'suggested_fix' => 'Add <link rel="canonical" href="https://example.com/page"> in the page <head> pointing to the primary version of the page.',
            'estimated_score_increase' => 4,
            'effort' => 'easy',
        ],
        'internal_links' => [
            'category'    => 'seo',
            'title'       => 'Improve internal linking network',
            'description' => 'Fewer than 3 internal links found. Internal links distribute PageRank equity and help crawler indexing.',
            'suggested_fix' => 'Link to at least 3 other relevant internal pages within your main body content using descriptive keyword anchor text.',
            'estimated_score_increase' => 3,
            'effort' => 'medium',
        ],
        'word_count' => [
            'category'    => 'seo',
            'title'       => 'Expand content length and quality',
            'description' => 'The word count is under 300 words. Lean content usually fails to rank because it doesn\'t demonstrate sufficient depth.',
            'suggested_fix' => 'Expand the page content to at least 300-500 words. Address related sub-questions, add examples, or define core terms.',
            'estimated_score_increase' => 5,
            'effort' => 'medium',
        ],
        'opengraph_tags' => [
            'category'    => 'seo',
            'title'       => 'Configure OpenGraph protocol tags',
            'description' => 'Missing OpenGraph tags. These meta tags define the card layouts displayed when your site is shared on social media and Slack.',
            'suggested_fix' => 'Add og:title, og:description, og:image, og:url, and og:type meta tags inside <head>. Use images at least 1200x630px for best results on Facebook and LinkedIn.',
            'estimated_score_increase' => 2,
            'effort' => 'easy',
        ],
        // GEO
        'llms_txt' => [
            'category'    => 'geo',
            'title'       => 'Create llms.txt file',
            'description' => 'No llms.txt file found. This emerging standard tells AI models how to understand and represent your website. Without it, LLMs may misinterpret your content.',
            'suggested_fix' => 'Create an llms.txt file at your domain root following the spec: start with "# Site Name", then "> Brief description", then list key sections and URLs in markdown format. See llmstxt.org for the specification.',
            'estimated_score_increase' => 8,
            'effort' => 'easy',
        ],
        'ai_bot' => [
            'category'    => 'geo',
            'title'       => 'Allow AI crawlers in robots.txt',
            'description' => 'One or more AI crawlers (GPTBot, ClaudeBot, PerplexityBot) are blocked in robots.txt. Blocking them means your content won\'t appear in AI-generated answers.',
            'suggested_fix' => 'Add explicit Allow rules in robots.txt: "User-agent: GPTBot\nAllow: /\n\nUser-agent: ClaudeBot\nAllow: /\n\nUser-agent: PerplexityBot\nAllow: /"',
            'estimated_score_increase' => 6,
            'effort' => 'easy',
        ],
        'semantic_depth' => [
            'category'    => 'geo',
            'title'       => 'Improve content semantic depth',
            'description' => 'The page content lacks semantic richness. AI models prefer content with clear assertions, statistics, expert quotes, and well-structured arguments.',
            'suggested_fix' => 'Add concrete statistics ("73% of users prefer..."), expert attributions, clear definitions, and structured comparisons. Use semantic HTML (article, section, aside) to organize content logically.',
            'estimated_score_increase' => 5,
            'effort' => 'medium',
        ],
        // Security
        'https' => [
            'category'    => 'security',
            'title'       => 'Enable HTTPS',
            'description' => 'The site is not using HTTPS. This is a critical security and ranking issue — Chrome marks HTTP sites as "Not Secure" and Google demotes them in rankings.',
            'suggested_fix' => 'Install an SSL certificate (free via Let\'s Encrypt) and redirect all HTTP traffic to HTTPS. Update all internal links to use https://. Most hosts offer one-click SSL setup.',
            'estimated_score_increase' => 12,
            'effort' => 'medium',
        ],
        'hsts' => [
            'category'    => 'security',
            'title'       => 'Add Strict-Transport-Security header',
            'description' => 'Missing HSTS header. Without it, browsers may still attempt insecure HTTP connections, leaving users vulnerable to downgrade attacks.',
            'suggested_fix' => 'Add this header to your server config: "Strict-Transport-Security: max-age=31536000; includeSubDomains". For Apache: add to .htaccess. For Nginx: add to server block.',
            'estimated_score_increase' => 3,
            'effort' => 'easy',
        ],
        'csp' => [
            'category'    => 'security',
            'title'       => 'Define Content-Security-Policy (CSP)',
            'description' => 'Missing Content-Security-Policy header. CSP is a powerful security header that prevents Cross-Site Scripting (XSS) and data injection attacks.',
            'suggested_fix' => 'Add a basic CSP header to your server configuration. Start with: "Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' \'unsafe-eval\' https://cdnjs.cloudflare.com; style-src \'self\' \'unsafe-inline\' https://fonts.googleapis.com;" and refine as needed.',
            'estimated_score_increase' => 4,
            'effort' => 'medium',
        ],
        'xframe' => [
            'category'    => 'security',
            'title'       => 'Add X-Frame-Options header',
            'description' => 'Missing X-Frame-Options header. Your site can be embedded in iframes on malicious sites for clickjacking attacks.',
            'suggested_fix' => 'Add "X-Frame-Options: SAMEORIGIN" to your server response headers. This prevents your site from being embedded in frames on other domains.',
            'estimated_score_increase' => 2,
            'effort' => 'easy',
        ],
        // Accessibility
        'html_lang' => [
            'category'    => 'accessibility',
            'title'       => 'Add language attribute to HTML tag',
            'description' => 'The <html> tag is missing a lang attribute. Screen readers need this to pronounce content correctly, and search engines use it for language detection.',
            'suggested_fix' => 'Add lang="en" (or your content language) to the <html> tag: <html lang="en">. Use the correct BCP 47 language code.',
            'estimated_score_increase' => 3,
            'effort' => 'easy',
        ],
        'viewport' => [
            'category'    => 'accessibility',
            'title'       => 'Add viewport meta tag',
            'description' => 'No viewport meta tag found. Without it, the page won\'t render properly on mobile devices and Google may penalize mobile rankings.',
            'suggested_fix' => 'Add <meta name="viewport" content="width=device-width, initial-scale=1.0"> inside <head>. Avoid user-scalable=no as it harms accessibility.',
            'estimated_score_increase' => 4,
            'effort' => 'easy',
        ],
        // Best Practices
        'doctype' => [
            'category'    => 'best_practices',
            'title'       => 'Add HTML5 doctype declaration',
            'description' => 'Missing or incorrect DOCTYPE declaration. Without <!DOCTYPE html>, browsers render in quirks mode which causes unpredictable layout behavior.',
            'suggested_fix' => 'Ensure the very first line of your HTML is: <!DOCTYPE html>. No content or whitespace should precede it.',
            'estimated_score_increase' => 2,
            'effort' => 'easy',
        ],
        'webp_images' => [
            'category'    => 'best_practices',
            'title'       => 'Use WebP image format',
            'description' => 'Images are served in legacy formats (JPEG/PNG) instead of WebP. WebP images are 25-34% smaller, improving load time and Core Web Vitals.',
            'suggested_fix' => 'Convert images to WebP format using tools like Squoosh.app or cwebp CLI. Use <picture> element with WebP source and JPEG/PNG fallback for older browsers.',
            'estimated_score_increase' => 2,
            'effort' => 'medium',
        ],
    ];

    public function __construct()
    {
        $this->auditRepo = new AuditRepository();
    }

    /**
     * Generate recommendations for an audit.
     *
     * @param int   $auditId
     * @param int   $websiteId
     * @param array $auditData Full audit JSON
     */
    public function generate(int $auditId, int $websiteId, array $auditData): void
    {
        $scores = $auditData['scores'] ?? [];
        $checks = $auditData['checks'] ?? [];

        $categories = ['seo', 'geo', 'security', 'accessibility', 'best_practices'];

        foreach ($categories as $category) {
            $checkList = $checks[$category] ?? [];
            $categoryScore = $scores[$category]['score'] ?? 100;

            foreach ($checkList as $check) {
                if (($check['status'] ?? 'pass') === 'pass') {
                    continue;
                }

                $slug = $this->slugify($check['name'] ?? '');
                $priority = $this->determinePriority((float)$categoryScore, $check);

                $fix = $this->lookupFix($slug, $check, $category);

                $this->auditRepo->insertRecommendation([
                    'audit_id'                => $auditId,
                    'website_id'              => $websiteId,
                    'issue_id'                => null,
                    'priority'                => $priority,
                    'category'                => $fix['category'] ?? $category,
                    'title'                   => $fix['title'],
                    'description'             => $fix['description'],
                    'suggested_fix'           => $fix['suggested_fix'],
                    'estimated_score_increase'=> $fix['estimated_score_increase'],
                    'effort'                  => $fix['effort'],
                ]);
            }
        }
    }

    private function determinePriority(float $categoryScore, array $check): string
    {
        $severity = $check['severity'] ?? 'low';
        $deduction = $check['deduction'] ?? 0;

        if ($categoryScore < 30 && in_array($severity, ['critical', 'high'])) {
            return 'quick_win';
        }
        if ($categoryScore < 50 && in_array($severity, ['critical', 'high'])) {
            return 'high';
        }
        if ($deduction >= 8) {
            return 'high';
        }
        if (in_array($severity, ['medium', 'warning'])) {
            return 'medium';
        }
        return 'low';
    }

    private function lookupFix(string $slug, array $check, string $category): array
    {
        if (isset($this->fixDatabase[$slug])) {
            return $this->fixDatabase[$slug];
        }

        foreach ($this->fixDatabase as $key => $fix) {
            if (strpos($slug, $key) !== false) {
                return $fix;
            }
        }

        $detail = $check['detail'] ?? '';
        $parts = explode(' — ', $detail);
        $problem = $parts[0] ?? $detail;
        $action = $parts[1] ?? null;

        return [
            'category'                => $category,
            'title'                   => $check['name'] ?? 'Fix issue',
            'description'             => $problem ?: ('This check failed: ' . ($check['name'] ?? 'unknown')),
            'suggested_fix'           => $action ?: 'Review and address this issue based on the check details.',
            'estimated_score_increase'=> $check['deduction'] ?? 2,
            'effort'                  => 'medium',
        ];
    }

    private function slugify(string $text): string
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '_', $text);
        return trim($text, '_');
    }
}
