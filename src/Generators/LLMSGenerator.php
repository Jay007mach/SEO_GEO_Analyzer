<?php
declare(strict_types=1);

namespace OptimAI\Generators;

/**
 * Generates llms.txt standard files.
 */
class LLMSGenerator
{
    public function generate(string $siteName, string $description, array $sections): string
    {
        $lines = [];
        $lines[] = "# " . $siteName;
        $lines[] = "> " . $description;
        $lines[] = "";

        foreach ($sections as $title => $links) {
            $lines[] = "## " . $title;
            foreach ($links as $label => $url) {
                $lines[] = "- [" . $label . "](" . $url . ")";
            }
            $lines[] = "";
        }

        return implode("\n", $lines);
    }
}
