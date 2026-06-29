<?php
declare(strict_types=1);

namespace OptimAI\Models;

/**
 * Project Model.
 */
class Project
{
    public ?int $id;
    public string $name;
    public ?string $description;
    public string $color;
    public string $status;
    public ?string $createdAt;

    public function __construct(
        string $name,
        ?string $description = null,
        string $color = '#cc785c',
        string $status = 'active',
        ?int $id = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->color = $color;
        $this->status = $status;
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['name'],
            $data['description'] ?? null,
            $data['color'] ?? '#cc785c',
            $data['status'] ?? 'active',
            isset($data['id']) ? (int) $data['id'] : null,
            $data['created_at'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'color' => $this->color,
            'status' => $this->status,
            'created_at' => $this->createdAt,
        ];
    }
}
