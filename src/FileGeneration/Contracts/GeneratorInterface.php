<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Contracts;

use OptimAI\FileGeneration\Context\WebsiteContext;
use OptimAI\FileGeneration\Validators\ValidationResult;

/**
 * Interface GeneratorInterface
 *
 * All deterministic file generators must implement this interface.
 */
interface GeneratorInterface
{
    /**
     * Generate the file content based exclusively on the provided WebsiteContext.
     */
    public function generate(WebsiteContext $context): string;

    /**
     * Validate the generated output.
     */
    public function validate(string $content): ValidationResult;

    /**
     * Export the generated content as a final string.
     */
    public function export(string $content): string;
}
