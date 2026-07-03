<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Exporters;

class FileExporter
{
    /**
     * Currently just returns the raw string content for injection into the UI Editor.
     * Could be extended later for direct zip/file downloads.
     */
    public function export(string $content, string $filename): string
    {
        return $content;
    }
}
