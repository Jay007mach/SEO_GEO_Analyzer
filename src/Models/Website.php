<?php
declare(strict_types=1);

namespace OptimAI\Models;

/**
 * Website Model.
 */
class Website
{
    public ?int $id;
    public int $projectId;
    public string $url;
    public string $domain;
    public ?string $cms;
    public ?string $createdAt;

    public function __construct(
        int $projectId,
        string $url,
        string $domain,
        ?string $cms = null,
        ?int $id = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->projectId = $projectId;
        $this->url = $url;
        $this->domain = $domain;
        $this->cms = $cms;
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['project_id'],
            $data['url'],
            $data['domain'],
            $data['cms'] ?? null,
            isset($data['id']) ? (int) $data['id'] : null,
            $data['created_at'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->projectId,
            'url' => $this->url,
            'domain' => $this->domain,
            'cms' => $this->cms,
            'created_at' => $this->createdAt,
        ];
    }
}
