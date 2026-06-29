<?php
declare(strict_types=1);

namespace OptimAI\Models;

/**
 * Audit Model.
 */
class Audit
{
    public ?int $id;
    public int $websiteId;
    public int $projectId;
    public string $url;
    public ?string $cms;
    public ?int $responseTimeMs;
    public ?float $pageSizeKb;
    public int $scoreOverall;
    public int $scoreSeo;
    public int $scoreGeo;
    public int $scoreSecurity;
    public int $scoreAccess;
    public int $scoreBp;
    public int $totalIssues;
    public int $criticalIssues;
    public int $warningIssues;
    public int $infoIssues;
    public int $passedChecks;
    public ?string $rawJson;
    public ?string $createdAt;

    public function __construct(
        int $websiteId,
        int $projectId,
        string $url,
        ?string $cms = null,
        ?int $responseTimeMs = null,
        ?float $pageSizeKb = null,
        int $scoreOverall = 0,
        int $scoreSeo = 0,
        int $scoreGeo = 0,
        int $scoreSecurity = 0,
        int $scoreAccess = 0,
        int $scoreBp = 0,
        int $totalIssues = 0,
        int $criticalIssues = 0,
        int $warningIssues = 0,
        int $infoIssues = 0,
        int $passedChecks = 0,
        ?string $rawJson = null,
        ?int $id = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->websiteId = $websiteId;
        $this->projectId = $projectId;
        $this->url = $url;
        $this->cms = $cms;
        $this->responseTimeMs = $responseTimeMs;
        $this->pageSizeKb = $pageSizeKb;
        $this->scoreOverall = $scoreOverall;
        $this->scoreSeo = $scoreSeo;
        $this->scoreGeo = $scoreGeo;
        $this->scoreSecurity = $scoreSecurity;
        $this->scoreAccess = $scoreAccess;
        $this->scoreBp = $scoreBp;
        $this->totalIssues = $totalIssues;
        $this->criticalIssues = $criticalIssues;
        $this->warningIssues = $warningIssues;
        $this->infoIssues = $infoIssues;
        $this->passedChecks = $passedChecks;
        $this->rawJson = $rawJson;
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['website_id'],
            (int) $data['project_id'],
            $data['url'],
            $data['cms'] ?? null,
            isset($data['response_time_ms']) ? (int) $data['response_time_ms'] : null,
            isset($data['page_size_kb']) ? (float) $data['page_size_kb'] : null,
            (int) ($data['score_overall'] ?? 0),
            (int) ($data['score_seo'] ?? 0),
            (int) ($data['score_geo'] ?? 0),
            (int) ($data['score_security'] ?? 0),
            (int) ($data['score_access'] ?? 0),
            (int) ($data['score_bp'] ?? 0),
            (int) ($data['total_issues'] ?? 0),
            (int) ($data['critical_issues'] ?? 0),
            (int) ($data['warning_issues'] ?? 0),
            (int) ($data['info_issues'] ?? 0),
            (int) ($data['passed_checks'] ?? 0),
            $data['raw_json'] ?? null,
            isset($data['id']) ? (int) $data['id'] : null,
            $data['created_at'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'website_id' => $this->websiteId,
            'project_id' => $this->projectId,
            'url' => $this->url,
            'cms' => $this->cms,
            'response_time_ms' => $this->responseTimeMs,
            'page_size_kb' => $this->pageSizeKb,
            'score_overall' => $this->scoreOverall,
            'score_seo' => $this->scoreSeo,
            'score_geo' => $this->scoreGeo,
            'score_security' => $this->scoreSecurity,
            'score_access' => $this->scoreAccess,
            'score_bp' => $this->scoreBp,
            'total_issues' => $this->totalIssues,
            'critical_issues' => $this->criticalIssues,
            'warning_issues' => $this->warningIssues,
            'info_issues' => $this->infoIssues,
            'passed_checks' => $this->passedChecks,
            'raw_json' => $this->rawJson,
            'created_at' => $this->createdAt,
        ];
    }
}
