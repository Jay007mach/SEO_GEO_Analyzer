<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Validators;

class ValidationResult
{
    private bool $isValid;
    private array $errors;

    public function __construct(bool $isValid = true, array $errors = [])
    {
        $this->isValid = $isValid;
        $this->errors = $errors;
    }

    public function isValid(): bool
    {
        return $this->isValid;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function addError(string $error): self
    {
        $this->isValid = false;
        $this->errors[] = $error;
        return $this;
    }
}
