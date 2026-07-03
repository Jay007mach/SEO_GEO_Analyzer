<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Validators;

class OrganizationSchemaValidator
{
    public function validate(string $content): ValidationResult
    {
        $result = new ValidationResult();
        
        $decoded = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $result->addError("Invalid JSON: " . json_last_error_msg());
            return $result;
        }
        
        if (!isset($decoded['@context']) || strpos(strtolower($decoded['@context']), 'schema.org') === false) {
            $result->addError("Missing or invalid @context. Must be https://schema.org");
        }
        
        if (!isset($decoded['@type']) || $decoded['@type'] !== 'Organization') {
            $result->addError("Missing or invalid @type. Must be 'Organization'");
        }
        
        if (empty($decoded['name'])) {
            $result->addError("Organization name is missing.");
        }
        
        return $result;
    }
}
