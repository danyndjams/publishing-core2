<?php
// src/Domain/Workflow/ValueObject/WorkflowDeadline.php

namespace RaphaPublishing\Domain\Workflow\ValueObject;

class WorkflowDeadline
{
    private ?\DateTimeImmutable $startDate;
    private ?\DateTimeImmutable $endDate;
    private ?\DateTimeImmutable $dueDate;
    private int $estimatedHours = 0;

    public function __construct(
        ?\DateTimeImmutable $startDate = null,
        ?\DateTimeImmutable $dueDate = null,
        int $estimatedHours = 0
    ) {
        $this->startDate = $startDate;
        $this->dueDate = $dueDate;
        $this->estimatedHours = $estimatedHours;

        if ($startDate && $dueDate && $startDate > $dueDate) {
            throw new \InvalidArgumentException("La date de début ne peut pas être après la date d'échéance.");
        }
    }

    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getDueDate(): ?\DateTimeImmutable
    {
        return $this->dueDate;
    }

    public function getEstimatedHours(): int
    {
        return $this->estimatedHours;
    }

    public function getDaysRemaining(): ?int
    {
        if (!$this->dueDate) {
            return null;
        }

        $now = new \DateTimeImmutable();
        if ($now > $this->dueDate) {
            return 0;
        }

        return (int) $now->diff($this->dueDate)->days;
    }

    public function isOverdue(): bool
    {
        if (!$this->dueDate) {
            return false;
        }

        return new \DateTimeImmutable() > $this->dueDate;
    }

    public function getEstimatedCompletionDate(): ?\DateTimeImmutable
    {
        if (!$this->startDate || $this->estimatedHours === 0) {
            return null;
        }

        return $this->startDate->modify("+{$this->estimatedHours} hours");
    }

    public function toArray(): array
    {
        return [
            'start_date' => $this->startDate?->format('Y-m-d H:i:s'),
            'due_date' => $this->dueDate?->format('Y-m-d H:i:s'),
            'estimated_hours' => $this->estimatedHours,
            'days_remaining' => $this->getDaysRemaining(),
            'is_overdue' => $this->isOverdue(),
        ];
    }
}