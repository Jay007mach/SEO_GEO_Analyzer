<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Validators;

class LlmsTxtValidator
{
    public function validate(string $content): ValidationResult
    {
        $result = new ValidationResult();
        
        if (empty(trim($content))) {
            $result->addError("Generated llms.txt is empty.");
        }
        
        return $result;
    }
}
