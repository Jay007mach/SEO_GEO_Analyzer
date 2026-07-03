<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Validators;

class RobotsValidator
{
    public function validate(string $content): ValidationResult
    {
        $result = new ValidationResult();
        
        $lines = explode("\n", $content);
        $userAgents = [];
        $allows = [];
        $disallows = [];
        $sitemaps = [];
        
        $currentUserAgent = null;
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || str_starts_with($line, '#')) continue;
            
            if (stripos($line, 'User-agent:') === 0) {
                $currentUserAgent = trim(substr($line, 11));
                $userAgents[] = $currentUserAgent;
                if (!isset($allows[$currentUserAgent])) $allows[$currentUserAgent] = [];
                if (!isset($disallows[$currentUserAgent])) $disallows[$currentUserAgent] = [];
            } elseif (stripos($line, 'Allow:') === 0 && $currentUserAgent) {
                $path = trim(substr($line, 6));
                if (in_array($path, $allows[$currentUserAgent])) {
                    $result->addError("Duplicate Allow directive for path: {$path} under User-agent: {$currentUserAgent}");
                }
                $allows[$currentUserAgent][] = $path;
            } elseif (stripos($line, 'Disallow:') === 0 && $currentUserAgent) {
                $path = trim(substr($line, 9));
                if (in_array($path, $disallows[$currentUserAgent])) {
                    $result->addError("Duplicate Disallow directive for path: {$path} under User-agent: {$currentUserAgent}");
                }
                $disallows[$currentUserAgent][] = $path;
            } elseif (stripos($line, 'Sitemap:') === 0) {
                $sitemap = trim(substr($line, 8));
                if (in_array($sitemap, $sitemaps)) {
                    $result->addError("Duplicate Sitemap directive: {$sitemap}");
                }
                $sitemaps[] = $sitemap;
            }
        }
        
        // Check conflicts
        foreach ($allows as $agent => $allowedPaths) {
            foreach ($allowedPaths as $allowedPath) {
                if (!empty($allowedPath) && in_array($allowedPath, $disallows[$agent] ?? [])) {
                    $result->addError("Conflicting Allow and Disallow directives for path: {$allowedPath} under User-agent: {$agent}");
                }
            }
        }
        
        return $result;
    }
}
