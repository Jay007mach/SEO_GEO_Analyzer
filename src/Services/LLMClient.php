<?php
declare(strict_types=1);

namespace OptimAI\Services;

/**
 * LLMClient — Provider-agnostic LLM HTTP client.
 * Supports OpenRouter (default) and Gemini as providers.
 * Reads config from environment variables loaded via config/env.php.
 */
class LLMClient
{
    private string $provider;
    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->provider = strtolower(trim($_ENV['AI_PROVIDER'] ?? getenv('AI_PROVIDER') ?: 'openrouter'));
        $this->model    = trim($_ENV['AI_MODEL'] ?? getenv('AI_MODEL') ?: 'openai/gpt-oss-120b:free');

        $this->apiKey = match ($this->provider) {
            'openrouter' => trim($_ENV['OPENROUTER_API_KEY'] ?? getenv('OPENROUTER_API_KEY') ?: ''),
            default      => '',
        };
    }

    /**
     * Send a prompt and return the generated text.
     *
     * @param  string $prompt  The full prompt text
     * @return string          Generated content
     * @throws \RuntimeException on API errors
     */
    public function generate(string $prompt): string
    {
        if (empty($this->apiKey)) {
            throw new \RuntimeException(
                "AI API key is not configured. Add your {$this->provider} API key to the .env file in the project root."
            );
        }

        return match ($this->provider) {
            'openrouter' => $this->callOpenRouter($prompt),
            default      => throw new \RuntimeException("Unknown AI provider: {$this->provider}. Use 'openrouter'."),
        };
    }

    /* ───── OpenRouter (OpenAI-compatible) ───── */

    private function callOpenRouter(string $prompt): string
    {
        $url = 'https://openrouter.ai/api/v1/chat/completions';

        $payload = json_encode([
            'models' => [
                $this->model,
                'google/gemma-4-31b-it:free',
                'meta-llama/llama-3.2-3b-instruct:free'
            ],
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature'      => 0.3,
            'max_tokens'       => 4096,
        ], JSON_UNESCAPED_SLASHES);

        $headers = implode("\r\n", [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
            'HTTP-Referer: http://localhost',
            'X-Title: OptimAI',
        ]);

        $response = $this->httpPost($url, $payload, $headers);
        $data = json_decode($response, true);

        // Error handling
        if (isset($data['error'])) {
            $msg = $data['error']['message'] ?? 'Unknown OpenRouter error';
            $code = $data['error']['code'] ?? 0;
            
            // Try to extract readable upstream rate limit messages
            if (isset($data['error']['metadata']['raw'])) {
                $rawMsg = $data['error']['metadata']['raw'];
                if (is_string($rawMsg)) {
                    $msg = $rawMsg;
                }
            }

            if ($code == 429 || str_contains(strtolower($msg), 'rate') || str_contains(strtolower($msg), 'quota')) {
                throw new \RuntimeException("OpenRouter free tier is currently overloaded. Please wait a moment and try again.");
            }
            throw new \RuntimeException("OpenRouter error ({$code}): {$msg}");
        }

        $text = $data['choices'][0]['message']['content'] ?? null;

        if ($text === null) {
            // Check if it's a reasoning model that put output in reasoning
            if (isset($data['choices'][0]['message']['reasoning'])) {
                $text = $data['choices'][0]['message']['reasoning'];
            } else {
                throw new \RuntimeException('AI returned an empty response (possibly due to token limits). Please try again.');
            }
        }

        return $this->stripCodeFencing(trim($text));
    }


    /* ───── Helpers ───── */

    private function httpPost(string $url, string $payload, string $headers): string
    {
        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => $headers,
                'content'       => $payload,
                'timeout'       => 60,
                'ignore_errors' => true,
            ],
        ]);

        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            throw new \RuntimeException(
                'Failed to connect to AI API. Check your network connection and API key.'
            );
        }

        return $response;
    }

    /**
     * Remove markdown code fences (```xml ... ```) that LLMs sometimes add.
     */
    private function stripCodeFencing(string $text): string
    {
        $text = trim($text);

        if (preg_match('/^```[a-zA-Z]*\r?\n(.*)\r?\n```$/s', $text, $m)) {
            return trim($m[1]);
        }

        return $text;
    }
}
