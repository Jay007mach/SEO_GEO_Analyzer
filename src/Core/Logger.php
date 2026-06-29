<?php
declare(strict_types=1);

namespace OptimAI\Core;

/**
 * Simple Logger for the application.
 */
class Logger
{
    private string $logFile;

    public function __construct(?string $logFile = null)
    {
        $this->logFile = $logFile ?? dirname(__DIR__, 2) . '/logs/app.log';
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    /**
     * Log an info message.
     */
    public function info(string $message): void
    {
        $this->log('INFO', $message);
    }

    /**
     * Log an error message.
     */
    public function error(string $message): void
    {
        $this->log('ERROR', $message);
    }

    private function log(string $level, string $message): void
    {
        $date = date('Y-m-d H:i:s');
        $formatted = sprintf("[%s] [%s]: %s\n", $date, $level, $message);
        file_put_contents($this->logFile, $formatted, FILE_APPEND);
    }
}
