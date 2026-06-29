<?php
declare(strict_types=1);

namespace OptimAI\Discovery;

/**
 * LLMS Analyzer
 * Checks the presence and content of llms.txt and llms-full.txt for LLM optimization.
 */
class LLMSAnalyzer
{
    /**
     * Analyze llms.txt and llms-full.txt files.
     */
    public function analyze(array $llmsFetch, array $llmsFullFetch): array
    {
        $result = [
            'llms_txt' => [
                'exists' => false,
                'status' => $llmsFetch['status'],
                'url' => $llmsFetch['url'],
                'word_count' => 0,
            ],
            'llms_full_txt' => [
                'exists' => false,
                'status' => $llmsFullFetch['status'],
                'url' => $llmsFullFetch['url'],
                'word_count' => 0,
            ],
        ];

        if ($llmsFetch['status'] === 200 && !empty(trim($llmsFetch['html']))) {
            $result['llms_txt']['exists'] = true;
            $result['llms_txt']['word_count'] = str_word_count($llmsFetch['html']);
        }

        if ($llmsFullFetch['status'] === 200 && !empty(trim($llmsFullFetch['html']))) {
            $result['llms_full_txt']['exists'] = true;
            $result['llms_full_txt']['word_count'] = str_word_count($llmsFullFetch['html']);
        }

        return $result;
    }
}
