<?php
// src/Domain/Workflow/Entity/Workflow.php

namespace RaphaPublishing\Domain\Workflow\Entity;

use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowStatus;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowType;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowPriority;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowDeadline;
use RaphaPublishing\Domain\Workflow\Events\WorkflowStarted;
use RaphaPublishing\Domain\Workflow\Events\WorkflowCompleted;
use RaphaPublishing\Domain\Workflow\Events\WorkflowStageChanged;
use RaphaPublishing\Domain\Workflow\Events\WorkflowRejected;
use RaphaPublishing\Domain\Workflow\Exceptions\InvalidWorkflowTransitionException;
use RaphaPublishing\Shared\Entity\BaseEntity;

class Workflow extends BaseEntity
{
    private ?int $id = null;
    private string $name;
    private string $description = '';
    private WorkflowType $type;
    private WorkflowStatus $status;
    private WorkflowPriority $priority;
    private WorkflowDeadline $deadline;
    private ?int $entityId = null; // ID du livre, article, etc.
    private string $entityType = ''; // 'book', 'article', 'contract'
    private ?int $createdBy = null;
    private ?int $assignedTo = null;
    private array $stages = [];
    private int $currentStageIndex = 0;
    private array $metadata = [];
    private ?\DateTimeImmutable $startedAt = null;
    private ?\DateTimeImmutable $completedAt = null;

    public function __construct(
        string $name,
        WorkflowType $type,
        WorkflowPriority $priority = null
    ) {
        $this->name = $name;
        $this->type = $type;
        $this->status = new WorkflowStatus(WorkflowStatus::PENDING);
        $this->priority = $priority ?? new WorkflowPriority(WorkflowPriority::MEDIUM);
        $this->deadline = new WorkflowDeadline();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new WorkflowStarted($this));
    }

    public function start(?int $assignedTo = null): void
    {
        if (!$this->status->isPending()) {
            throw new InvalidWorkflowTransitionException(
                "Le workflow doit être en attente pour être démarré."
            );
        }

        $this->assignedTo = $assignedTo;
        $this->startedAt = new \DateTimeImmutable();
        $this->changeStatus(new WorkflowStatus(WorkflowStatus::IN_PROGRESS));
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function advanceToNextStage(): void
    {
        if ($this->currentStageIndex >= count($this->stages) - 1) {
            $this->complete();
            return;
        }

        $this->currentStageIndex++;
        $this->updatedAt = new \DateTimeImmutable();
        
        $this->recordEvent(new WorkflowStageChanged($this, $this->getCurrentStage()));
    }

    public function complete(): void
    {
        if ($this->status->isCompleted() || $this->status->isRejected()) {
            return;
        }

        $this->changeStatus(new WorkflowStatus(WorkflowStatus::COMPLETED));
        $this->completedAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        
        $this->recordEvent(new WorkflowCompleted($this));
    }

    public function reject(string $reason = ''): void
    {
        if ($this->status->isRejected() || $this->status->isCompleted()) {
            return;
        }

        $this->changeStatus(new WorkflowStatus(WorkflowStatus::REJECTED));
        $this->metadata['rejection_reason'] = $reason;
        $this->completedAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        
        $this->recordEvent(new WorkflowRejected($this, $reason));
    }

    public function changeStatus(WorkflowStatus $newStatus): void
    {
        $this->status = $this->status->transitionTo($newStatus);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function addStage(WorkflowStage $stage): void
    {
        $this->stages[] = $stage;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getCurrentStage(): ?WorkflowStage
    {
        if (!isset($this->stages[$this->currentStageIndex])) {
            return null;
        }

        return $this->stages[$this->currentStageIndex];
    }

    public function getPreviousStage(): ?WorkflowStage
    {
        $index = $this->currentStageIndex - 1;
        if ($index < 0 || !isset($this->stages[$index])) {
            return null;
        }

        return $this->stages[$index];
    }

    public function getNextStage(): ?WorkflowStage
    {
        $index = $this->currentStageIndex + 1;
        if (!isset($this->stages[$index])) {
            return null;
        }

        return $this->stages[$index];
    }

    public function getProgress(): int
    {
        if (empty($this->stages)) {
            return 0;
        }

        if ($this->status->isCompleted()) {
            return 100;
        }

        if ($this->status->isRejected() || $this->status->isCancelled()) {
            return 0;
        }

        return (int) (($this->currentStageIndex / count($this->stages)) * 100);
    }

    public function isOverdue(): bool
    {
        return $this->deadline->isOverdue() && !$this->status->isTerminal();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
    public function getType(): WorkflowType { return $this->type; }
    public function getStatus(): WorkflowStatus { return $this->status; }
    public function getPriority(): WorkflowPriority { return $this->priority; }
    public function getDeadline(): WorkflowDeadline { return $this->deadline; }
    public function getEntityId(): ?int { return $this->entityId; }
    public function getEntityType(): string { return $this->entityType; }
    public function getCreatedBy(): ?int { return $this->createdBy; }
    public function getAssignedTo(): ?int { return $this->assignedTo; }
    public function getStages(): array { return $this->stages; }
    public function getCurrentStageIndex(): int { return $this->currentStageIndex; }
    public function getMetadata(): array { return $this->metadata; }
    public function getStartedAt(): ?\DateTimeImmutable { return $this->startedAt; }
    public function getCompletedAt(): ?\DateTimeImmutable { return $this->completedAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setEntityId(int $entityId): void { $this->entityId = $entityId; }
    public function setEntityType(string $entityType): void { $this->entityType = $entityType; }
    public function setCreatedBy(int $createdBy): void { $this->createdBy = $createdBy; }
    public function setAssignedTo(?int $assignedTo): void { $this->assignedTo = $assignedTo; }
    public function setDeadline(WorkflowDeadline $deadline): void { $this->deadline = $deadline; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }
    public function setPriority(WorkflowPriority $priority): void { $this->priority = $priority; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type->getValue(),
            'type_label' => $this->type->getLabel(),
            'status' => $this->status->getValue(),
            'status_label' => $this->status->getLabel(),
            'status_color' => $this->status->getColor(),
            'priority' => $this->priority->getValue(),
            'priority_label' => $this->priority->getLabel(),
            'deadline' => $this->deadline->toArray(),
            'entity_id' => $this->entityId,
            'entity_type' => $this->entityType,
            'created_by' => $this->createdBy,
            'assigned_to' => $this->assignedTo,
            'current_stage' => $this->getCurrentStage()?->toArray(),
            'progress' => $this->getProgress(),
            'is_overdue' => $this->isOverdue(),
            'stages' => array_map(fn($stage) => $stage->toArray(), $this->stages),
            'metadata' => $this->metadata,
            'started_at' => $this->startedAt?->format('Y-m-d H:i:s'),
            'completed_at' => $this->completedAt?->format('Y-m-d H:i:s'),
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}