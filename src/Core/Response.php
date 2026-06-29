<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * Represents an HTTP response.
 */
class Response
{
    public int $statusCode;
    public string $body;
    public array $headers;
    public ?string $error;
    public float $timeMs;

    public function __construct(int $statusCode, string $body, array $headers = [], ?string $error = null, float $timeMs = 0.0)
    {
        $this->statusCode = $statusCode;
        $this->body = $body;
        $this->headers = $headers;
        $this->error = $error;
        $this->timeMs = $timeMs;
    }
}
