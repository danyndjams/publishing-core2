<?php
// src/Domain/Analytics/Entity/Report.php

namespace RaphaPublishing\Domain\Analytics\Entity;

use RaphaPublishing\Domain\Analytics\ValueObject\TimeRange;
use RaphaPublishing\Domain\Analytics\Events\ReportGenerated;
use RaphaPublishing\Shared\Entity\BaseEntity;

class Report extends BaseEntity
{
    private ?int $id = null;
    private string $name;
    private string $description = '';
    private array $metrics = [];
    private TimeRange $timeRange;
    private array $filters = [];
    private array $data = [];
    private string $format = 'json';
    private ?int $generatedBy = null;
    private ?\DateTimeImmutable $generatedAt = null;
    private bool $isScheduled = false;
    private ?string $schedule = null;
    private array $recipients = [];
    private array $metadata = [];

    public function __construct(
        string $name,
        TimeRange $timeRange,
        array $metrics = []
    ) {
        $this->name = $name;
        $this->timeRange = $timeRange;
        $this->metrics = $metrics;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function generate(array $data): void
    {
        $this->data = $data;
        $this->generatedAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->recordEvent(new ReportGenerated($this));
    }

    public function setScheduled(string $schedule, array $recipients): void
    {
        $this->isScheduled = true;
        $this->schedule = $schedule;
        $this->recipients = $recipients;
        $this->updatedAt = new \DateTimeImmutable();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
    public function getMetrics(): array { return $this->metrics; }
    public function getTimeRange(): TimeRange { return $this->timeRange; }
    public function getFilters(): array { return $this->filters; }
    public function getData(): array { return $this->data; }
    public function getFormat(): string { return $this->format; }
    public function getGeneratedBy(): ?int { return $this->generatedBy; }
    public function getGeneratedAt(): ?\DateTimeImmutable { return $this->generatedAt; }
    public function isScheduled(): bool { return $this->isScheduled; }
    public function getSchedule(): ?string { return $this->schedule; }
    public function getRecipients(): array { return $this->recipients; }
    public function getMetadata(): array { return $this->metadata; }

    public function setId(int $id): void { $this->id = $id; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setFilters(array $filters): void { $this->filters = $filters; }
    public function setFormat(string $format): void { $this->format = $format; }
    public function setGeneratedBy(int $generatedBy): void { $this->generatedBy = $generatedBy; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'metrics' => $this->metrics,
            'time_range' => $this->timeRange->toArray(),
            'filters' => $this->filters,
            'data' => $this->data,
            'format' => $this->format,
            'generated_by' => $this->generatedBy,
            'generated_at' => $this->generatedAt?->format('Y-m-d H:i:s'),
            'is_scheduled' => $this->isScheduled,
            'schedule' => $this->schedule,
            'recipients' => $this->recipients,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}