<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Generators;

use OptimAI\FileGeneration\Contracts\GeneratorInterface;
use OptimAI\FileGeneration\Context\WebsiteContext;
use OptimAI\FileGeneration\Validators\ValidationResult;
use OptimAI\FileGeneration\Validators\RobotsValidator;
use OptimAI\FileGeneration\Helpers\GeneratorHelper;

class RobotsGenerator implements GeneratorInterface
{
    /**
     * AI Crawlers
     */
    private const AI_BOTS = [
        'GPTBot',
        'ChatGPT-User',
        'Google-Extended',
        'Anthropic-ai',
        'Claude-Web',
        'CCBot',
        'Omgilibot',
        'Bytespider',
        'PerplexityBot',
        'Applebot-Extended',
        'Amazonbot',
        'FacebookBot'
    ];

    /**
     * CMS Profiles
     */
    private const CMS_RULES = [

        'wordpress' => [

            'allow' => [
                '/wp-admin/admin-ajax.php'
            ],

            'disallow' => [
                '/wp-admin/',
                '/wp-includes/'
            ]
        ],

        'shopify' => [

            'allow' => [],

            'disallow' => [
                '/admin',
                '/cart',
                '/orders',
                '/checkouts/'
            ]
        ],

        'laravel' => [

            'allow' => [],

            'disallow' => [
                '/storage/',
                '/vendor/'
            ]
        ],

        'magento' => [

            'allow' => [],

            'disallow' => [
                '/admin/',
                '/downloader/'
            ]
        ],

        'drupal' => [

            'allow' => [],

            'disallow' => [
                '/admin/'
            ]
        ]
    ];

    public function generate(WebsiteContext $context): string
    {
        $allowRules = [];
        $disallowRules = [];
        $sitemaps = [];

        /*
        |--------------------------------------------------------------------------
        | Collect Crawl Data
        |--------------------------------------------------------------------------
        */

        $disallowRules = array_merge(
            $disallowRules,
            $context->detectedAdminPaths,
            $context->detectedLoginPaths,
            $context->detectedApis
        );

        /*
        |--------------------------------------------------------------------------
        | Merge CMS Rules
        |--------------------------------------------------------------------------
        */

        $cms = strtolower(trim((string) $context->cms));

        if (isset(self::CMS_RULES[$cms])) {

            $allowRules = array_merge(
                $allowRules,
                self::CMS_RULES[$cms]['allow']
            );

            $disallowRules = array_merge(
                $disallowRules,
                self::CMS_RULES[$cms]['disallow']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Normalize Rules
        |--------------------------------------------------------------------------
        */

        $allowRules = $this->normalizePaths($allowRules);
        $disallowRules = $this->normalizePaths($disallowRules);

        /*
        |--------------------------------------------------------------------------
        | Collapse Redundant Paths (Disallows)
        |--------------------------------------------------------------------------
        */

        $disallowRules = $this->collapsePaths($disallowRules);

        /*
        |--------------------------------------------------------------------------
        | Remove Conflicts
        |--------------------------------------------------------------------------
        */

        // If a disallow rule is exactly equal to an allow rule, or if an allow rule 
        // is broader than a disallow rule, we remove the disallow rule.
        $finalDisallow = [];
        foreach ($disallowRules as $dRule) {
            $conflict = false;
            foreach ($allowRules as $aRule) {
                if ($dRule === $aRule) {
                    $conflict = true;
                    break;
                }
                // If allow is /api/ and disallow is /api/login, disallow is redundant because /api/ is allowed
                // Wait, if allow is /api/ and disallow is /api/, it's caught above.
            }
            if (!$conflict) {
                $finalDisallow[] = $dRule;
            }
        }
        $disallowRules = $finalDisallow;

        // Also, if an allow rule is fully covered by a allow rule, we can collapse allow rules? 
        // We'll just keep allow rules as they are, but remove duplicates.
        $allowRules = array_values(array_unique($allowRules));

        /*
        |--------------------------------------------------------------------------
        | Sitemap Discovery
        |--------------------------------------------------------------------------
        */

        $sitemaps = $this->collectSitemaps($context);

        /*
        |--------------------------------------------------------------------------
        | Render
        |--------------------------------------------------------------------------
        */

        return $this->buildRobots(
            $allowRules,
            $disallowRules,
            $sitemaps
        );
    }


    private function normalizePaths(array $paths): array
    {
        $normalized = [];

        foreach ($paths as $path) {

            if (!is_string($path)) {
                continue;
            }

            $path = GeneratorHelper::normalizePath($path);

            if ($path === '' || !GeneratorHelper::validatePath($path)) {
                continue;
            }

            // Directory-style paths (no file extension) get a trailing slash
            // so they match every path beneath them, not just the exact string.
            if (!str_contains($path, '.') && substr($path, -1) !== '/') {
                $path .= '/';
            }

            $normalized[] = $path;
        }

        return GeneratorHelper::sortOutput(GeneratorHelper::removeDuplicates($normalized));
    }

    private function collapsePaths(array $paths): array
    {
        $collapsed = [];
        
        // Extract base directories to collapse deep paths
        foreach ($paths as $path) {
            // Group paths by their root directory, e.g. /api/login -> /api/
            if (preg_match('#^(/[a-zA-Z0-9_-]+/)#', $path, $matches)) {
                $collapsed[] = $matches[1];
            } else {
                $collapsed[] = $path;
            }
        }
        
        $collapsed = array_unique($collapsed);
        sort($collapsed);
        
        // Remove redundant paths where one is a strict sub-path of another
        $final = [];
        foreach ($collapsed as $path) {
            $isRedundant = false;
            foreach ($final as $f) {
                if ($f !== '/' && str_starts_with($path, $f)) {
                    $isRedundant = true;
                    break;
                }
            }
            if (!$isRedundant) {
                $final[] = $path;
            }
        }
        
        return $final;
    }

    private function collectSitemaps(
        WebsiteContext $context
    ): array {
        $maps = [];

        foreach ($context->detectedSitemaps as $map) {

            $map = trim($map);

            if ($map !== '') {
                $maps[] = $map;
            }
        }

        if (
            empty($maps)
            && !empty($context->existingRobotsTxt)
        ) {

            preg_match_all(
                '/Sitemap:\s*(.+)/i',
                $context->existingRobotsTxt,
                $matches
            );

            if (!empty($matches[1])) {

                foreach ($matches[1] as $m) {

                    $maps[] = trim($m);

                }
            }
        }

        if (empty($maps)) {

            $maps[] =
                rtrim($context->finalUrl, '/')
                . '/sitemap.xml';
        }

        // Drop anything that isn't a well-formed absolute URL so we never
        // emit a malformed Sitemap directive.
        $maps = array_values(array_filter($maps, [GeneratorHelper::class, 'validateUrl']));

        return GeneratorHelper::sortOutput(GeneratorHelper::removeDuplicates($maps));
    }


    private function buildRobots(
        array $allowRules,
        array $disallowRules,
        array $sitemaps
    ): string {
        $lines = [];

        /*
        |--------------------------------------------------------------------------
        | Default Rules
        |--------------------------------------------------------------------------
        */

        $lines[] = "# ====================================";
        $lines[] = "# OptimAI Generated robots.txt";
        $lines[] = "# ====================================";
        $lines[] = "";

        $lines[] = "User-agent: *";

        foreach ($allowRules as $rule) {

            $lines[] = "Allow: {$rule}";

        }

        foreach ($disallowRules as $rule) {

            $lines[] = "Disallow: {$rule}";

        }

        /*
        |--------------------------------------------------------------------------
        | AI Crawlers
        |--------------------------------------------------------------------------
        */

        if (getenv('BLOCK_AI_CRAWLERS') === 'true') {

            $lines[] = "";
            $lines[] = "# ====================================";
            $lines[] = "# AI Crawlers";
            $lines[] = "# ====================================";

            foreach (self::AI_BOTS as $bot) {

                $lines[] = "";

                $lines[] = "User-agent: {$bot}";
                $lines[] = "Disallow: /";

            }
        }

        /*
        |--------------------------------------------------------------------------
        | Sitemap
        |--------------------------------------------------------------------------
        */

        if (!empty($sitemaps)) {

            $lines[] = "";
            $lines[] = "# ====================================";
            $lines[] = "# Sitemap";
            $lines[] = "# ====================================";

            foreach ($sitemaps as $map) {

                $lines[] = "Sitemap: {$map}";

            }
        }

        return implode(PHP_EOL, $lines) . PHP_EOL;
    }


    public function validate(string $content): ValidationResult
    {
        $validator = new RobotsValidator();

        return $validator->validate($content);
    }

    public function export(string $content): string
    {
        return $content;
    }

}