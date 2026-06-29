<?php
declare(strict_types=1);

namespace OptimAI\Generators;

/**
 * Generates Robots.txt files.
 */
class RobotsGenerator
{
    public function generate(array $rules, ?string $sitemapUrl = null): string
    {
        $lines = [];
        foreach ($rules as $ua => $directives) {
            $lines[] = "User-agent: " . $ua;
            foreach ($directives['allow'] ?? [] as $allow) {
                $lines[] = "Allow: " . $allow;
            }
            foreach ($directives['disallow'] ?? [] as $disallow) {
                $lines[] = "Disallow: " . $disallow;
            }
            $lines[] = "";
        }

        if ($sitemapUrl) {
            $lines[] = "Sitemap: " . $sitemapUrl;
        }

        return implode("\n", $lines);
    }
}
