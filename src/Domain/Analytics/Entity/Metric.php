<?php
// src/Domain/Analytics/Entity/Metric.php

namespace RaphaPublishing\Domain\Analytics\Entity;

use RaphaPublishing\Domain\Analytics\ValueObject\MetricType;
use RaphaPublishing\Domain\Analytics\ValueObject\TimeRange;
use RaphaPublishing\Shared\Entity\BaseEntity;

class Metric extends BaseEntity
{
    private ?int $id = null;
    private MetricType $type;
    private string $value;
    private TimeRange $timeRange;
    private array $dimensions = [];
    private array $metadata = [];
    private ?int $entityId = null;
    private ?string $entityType = null;

    public function __construct(
        MetricType $type,
        string $value,
        TimeRange $timeRange,
        array $dimensions = []
    ) {
        $this->type = $type;
        $this->value = $value;
        $this->timeRange = $timeRange;
        $this->dimensions = $dimensions;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateValue(string $value): void
    {
        $this->value = $value;
        $this->updatedAt = new \DateTimeImmutable();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getType(): MetricType { return $this->type; }
    public function getValue(): string { return $this->value; }
    public function getTimeRange(): TimeRange { return $this->timeRange; }
    public function getDimensions(): array { return $this->dimensions; }
    public function getMetadata(): array { return $this->metadata; }
    public function getEntityId(): ?int { return $this->entityId; }
    public function getEntityType(): ?string { return $this->entityType; }

    public function setId(int $id): void { $this->id = $id; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }
    public function setEntityId(int $entityId): void { $this->entityId = $entityId; }
    public function setEntityType(string $entityType): void { $this->entityType = $entityType; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->getValue(),
            'type_label' => $this->type->getLabel(),
            'category' => $this->type->getCategory(),
            'icon' => $this->type->getIcon(),
            'value' => $this->value,
            'time_range' => $this->timeRange->toArray(),
            'dimensions' => $this->dimensions,
            'entity_id' => $this->entityId,
            'entity_type' => $this->entityType,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}