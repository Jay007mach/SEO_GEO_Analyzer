<?php
declare(strict_types=1);

namespace OptimAI\Models;

/**
 * Recommendation Model.
 */
class Recommendation
{
    public ?int $id;
    public int $auditId;
    public int $websiteId;
    public ?int $issueId;
    public string $priority;
    public string $category;
    public string $title;
    public string $description;
    public ?string $suggestedFix;
    public int $estimatedScoreIncrease;
    public string $effort;

    public function __construct(
        int $auditId,
        int $websiteId,
        string $priority,
        string $category,
        string $title,
        string $description,
        ?string $suggestedFix = null,
        int $estimatedScoreIncrease = 0,
        string $effort = 'easy',
        ?int $issueId = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->auditId = $auditId;
        $this->websiteId = $websiteId;
        $this->issueId = $issueId;
        $this->priority = $priority;
        $this->category = $category;
        $this->title = $title;
        $this->description = $description;
        $this->suggestedFix = $suggestedFix;
        $this->estimatedScoreIncrease = $estimatedScoreIncrease;
        $this->effort = $effort;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['audit_id'],
            (int) $data['website_id'],
            $data['priority'],
            $data['category'],
            $data['title'],
            $data['description'],
            $data['suggested_fix'] ?? null,
            (int) ($data['estimated_score_increase'] ?? 0),
            $data['effort'] ?? 'easy',
            isset($data['issue_id']) ? (int) $data['issue_id'] : null,
            isset($data['id']) ? (int) $data['id'] : null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'audit_id' => $this->auditId,
            'website_id' => $this->websiteId,
            'issue_id' => $this->issueId,
            'priority' => $this->priority,
            'category' => $this->category,
            'title' => $this->title,
            'description' => $this->description,
            'suggested_fix' => $this->suggestedFix,
            'estimated_score_increase' => $this->estimatedScoreIncrease,
            'effort' => $this->effort,
        ];
    }
}
