<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration;

use OptimAI\FileGeneration\Context\WebsiteContextBuilder;
use OptimAI\FileGeneration\Exporters\FileExporter;
use OptimAI\Repositories\AuditRepository;

class FileGenerationEngine
{
    private array $generators = [
        'robots'          => \OptimAI\FileGeneration\Generators\RobotsGenerator::class,
        'sitemap'         => \OptimAI\FileGeneration\Generators\SitemapGenerator::class,
        'schema-org'      => \OptimAI\FileGeneration\Generators\OrganizationSchemaGenerator::class,
        'product-schema'  => \OptimAI\FileGeneration\Generators\ProductSchemaGenerator::class,
        'llms-txt'        => \OptimAI\FileGeneration\Generators\LlmsTxtGenerator::class,
    ];

    private array $filenames = [
        'robots'          => 'robots.txt',
        'sitemap'         => 'sitemap.xml',
        'schema-org'      => 'schema-org.json',
        'product-schema'  => 'product-schema.json',
        'llms-txt'        => 'llms.txt',
    ];

    public function generate(int $auditId, string $fileType): array
    {
        if (!isset($this->generators[$fileType])) {
            return [
                'success' => false,
                'error'   => 'Invalid file type: ' . $fileType,
            ];
        }

        $auditRepo = new AuditRepository();
        $audit = $auditRepo->getFullAudit($auditId);

        if (!$audit) {
            return [
                'success' => false,
                'error'   => 'Audit not found.',
            ];
        }

        try {
            $rawJson = is_string($audit['raw_json'] ?? '') ? json_decode($audit['raw_json'], true) : ($audit['raw_json'] ?? []);
            if (!is_array($rawJson)) {
                $rawJson = [];
            }
            
            $builder = new WebsiteContextBuilder();
            $context = $builder->build($rawJson);

            $generatorClass = $this->generators[$fileType];
            /** @var \OptimAI\FileGeneration\Contracts\GeneratorInterface $generator */
            $generator = new $generatorClass();

            $content = $generator->generate($context);
            
            $validation = $generator->validate($content);
            if (!$validation->isValid()) {
                return [
                    'success' => false,
                    'error'   => 'Validation failed: ' . implode(' | ', $validation->getErrors()),
                ];
            }

            $exporter = new FileExporter();
            $finalContent = $exporter->export($content, $this->filenames[$fileType]);

            $result = [
                'success'   => true,
                'content'   => $finalContent,
                'file_type' => $fileType,
                'filename'  => $this->filenames[$fileType],
            ];

            // Large sitemaps split into a sitemap index plus additional
            // chunk files; expose those so callers can persist them too.
            if ($generator instanceof \OptimAI\FileGeneration\Generators\SitemapGenerator) {
                $chunks = $generator->getAdditionalChunks();
                if (!empty($chunks)) {
                    $result['additional_files'] = $chunks;
                }
            }

            return $result;
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error'   => 'Engine Error: ' . $e->getMessage(),
            ];
        }
    }
}
