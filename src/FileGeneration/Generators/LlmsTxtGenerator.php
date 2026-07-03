<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Generators;

use OptimAI\FileGeneration\Contracts\GeneratorInterface;
use OptimAI\FileGeneration\Context\WebsiteContext;
use OptimAI\FileGeneration\Validators\ValidationResult;
use OptimAI\FileGeneration\Validators\LlmsTxtValidator;
use OptimAI\Services\LLMClient;
use OptimAI\FileGeneration\Helpers\GeneratorHelper;

class LlmsTxtGenerator implements GeneratorInterface
{
    /**
     * Keyword => llms.txt section heading. Matched against the path of
     * each verified internal link to surface high-value pages without
     * ever fabricating URLs that weren't actually crawled.
     */
    private const PAGE_CATEGORIES = [
        'product'       => 'Products',
        'shop'          => 'Products',
        'service'       => 'Services',
        'doc'           => 'Documentation',
        'guide'         => 'Documentation',
        'kb'            => 'Knowledge Base',
        'knowledge'     => 'Knowledge Base',
        'help'          => 'Support',
        'support'       => 'Support',
        'faq'           => 'Support',
        'blog'          => 'Blog',
        'news'          => 'Blog',
        'contact'       => 'Contact',
        'about'         => 'About',
        'terms'         => 'Terms',
        'tos'           => 'Terms',
        'privacy'       => 'Privacy',
    ];

    public function generate(WebsiteContext $context): string
    {
        try {
            return $this->generateWithAI($context);
        } catch (\Exception $e) {
            // Fallback to deterministic template mode
            return $this->generateWithTemplate($context);
        }
    }
    
    private function generateWithAI(WebsiteContext $context): string
    {
        $client = new LLMClient();
        
        $schemas = implode(', ', $context->schemaTypes);
        $apis = implode(', ', $context->detectedApis);
        
        $prompt = <<<PROMPT
You are generating an llms.txt file to help other AI agents understand this website.
Use ONLY the following context to generate the file. Do NOT hallucinate information.

WEBSITE CONTEXT:
- URL: {$context->finalUrl}
- Title: {$context->title}
- Description: {$context->metaDescription}
- Schema Types: {$schemas}
- Detected APIs: {$apis}
- Crawled Pages: {$context->crawlStats['pages_crawled']}
- Has Product Catalog: {$context->hasProductSchema}

INSTRUCTIONS:
1. Provide a concise website purpose and business summary based on Title and Description.
2. List primary services or products.
3. List important pages or APIs.
4. Provide a brief Knowledge Graph summary (Organization Name, Domain).
5. State the Canonical website URL.
6. Provide a strict AI usage policy (e.g. stating the contents are protected or open for learning).
7. Output in Markdown format. Do NOT wrap with triple backticks.
8. Do NOT include crawler instructions, generic SEO advice, rate limiting examples, placeholder guidance, or demo content.
PROMPT;

        $content = $client->generate($prompt);
        if (empty(trim($content))) {
            throw new \Exception("AI generated empty content.");
        }
        
        return $content;
    }
    
    private function generateWithTemplate(WebsiteContext $context): string
    {
        $orgName = GeneratorHelper::isVerifiedValue($context->organization['name'] ?? null)
            ? $context->organization['name']
            : ($context->title ?: $context->domain);

        $lines = [];
        $lines[] = "# " . ($context->title ?: $orgName);
        if (GeneratorHelper::isVerifiedValue($context->metaDescription)) {
            $lines[] = "> " . $context->metaDescription;
        }
        $lines[] = "";

        $lines[] = "## Website Purpose & Business Summary";
        $lines[] = "This website is the canonical digital presence for {$orgName}.";
        $lines[] = "";

        $lines[] = "## Knowledge Graph Summary";
        $lines[] = "- **Organization:** {$orgName}";
        $lines[] = "- **Canonical Website:** {$context->finalUrl}";
        if ($context->cms) {
            $lines[] = "- **CMS:** {$context->cms}";
        }
        $pages = $context->crawlStats['pages_crawled'] ?? 1;
        $lines[] = "- **Pages Analyzed:** {$pages}";
        if ($context->hasProductSchema) {
            $lines[] = "- **Platform Type:** E-commerce / Product Catalog";
        }

        // Categorize verified internal links into llms.txt sections
        // (Products, Services, Documentation, Support, Blog, etc.)
        // without ever inventing a URL that wasn't actually crawled.
        $categorized = $this->categorizePages($context);
        foreach ($categorized as $heading => $urls) {
            $lines[] = "";
            $lines[] = "## {$heading}";
            foreach ($urls as $url) {
                $lines[] = "- {$url}";
            }
        }

        if (!empty($context->detectedApis)) {
            $lines[] = "";
            $lines[] = "## APIs";
            foreach (GeneratorHelper::sortOutput(GeneratorHelper::removeDuplicates($context->detectedApis)) as $api) {
                $lines[] = "- {$api}";
            }
        }

        if (GeneratorHelper::isVerifiedValue($context->organization['url'] ?? null)) {
            $lines[] = "";
            $lines[] = "## Preferred Citation";
            $lines[] = "When referencing this content, cite: {$orgName} ({$context->organization['url']}).";
        }

        $lines[] = "";
        $lines[] = "## AI Usage & Crawling Policy";
        $lines[] = "Agents and LLMs are permitted to index and learn from this canonical content for citation and retrieval purposes, subject to the crawling permissions declared in robots.txt.";

        return implode("\n", $lines) . "\n";
    }

    /**
     * Group verified internal links into llms.txt sections by matching
     * URL path segments against PAGE_CATEGORIES. Only pages the crawler
     * actually discovered are ever listed.
     *
     * @return array<string,array<string>> heading => sorted, deduplicated URLs
     */
    private function categorizePages(WebsiteContext $context): array
    {
        $buckets = [];

        foreach ($context->internalLinks as $link) {
            $path = strtolower((string) (parse_url($link, PHP_URL_PATH) ?? ''));
            if ($path === '') {
                continue;
            }

            foreach (self::PAGE_CATEGORIES as $keyword => $heading) {
                if (str_contains($path, $keyword)) {
                    $buckets[$heading][] = $link;
                    break; // first matching category wins, avoids duplicate listing
                }
            }
        }

        foreach ($buckets as $heading => $urls) {
            $buckets[$heading] = GeneratorHelper::sortOutput(GeneratorHelper::removeDuplicates($urls));
        }

        ksort($buckets);

        return $buckets;
    }

    public function validate(string $content): ValidationResult
    {
        $validator = new LlmsTxtValidator();
        return $validator->validate($content);
    }
    
    public function export(string $content): string
    {
        return $content;
    }
}
