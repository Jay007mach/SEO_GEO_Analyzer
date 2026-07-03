<?php
declare(strict_types=1);

namespace OptimAI\Services;

use OptimAI\Repositories\AuditRepository;

/**
 * AIFileService — Orchestrator for AI-powered file generation.
 * Reads AI config from .env (no DB storage of keys).
 * Uses LLMClient which supports OpenRouter and Gemini.
 */
class AIFileService
{
    private const ALLOWED_TYPES = [
        'robots'         => 'robots.txt',
        'sitemap'        => 'sitemap.xml',
        'schema-org'     => 'schema-org.json',
        'llms-txt'       => 'llms.txt',
    ];

    /**
     * Generate a file using the deterministic file generation engine.
     *
     * @param  int    $auditId   The audit to base generation on
     * @param  string $fileType  One of the ALLOWED_TYPES keys
     * @return array             {success, content, file_type, filename} or {success, error}
     */
    public function generate(int $auditId, string $fileType): array
    {
        // Validate file type
        if (!isset(self::ALLOWED_TYPES[$fileType])) {
            return [
                'success' => false,
                'error'   => 'Invalid file type: ' . $fileType
                           . '. Allowed: ' . implode(', ', array_keys(self::ALLOWED_TYPES)),
            ];
        }

        $engine = new \OptimAI\FileGeneration\FileGenerationEngine();
        return $engine->generate($auditId, $fileType);
    }

}
