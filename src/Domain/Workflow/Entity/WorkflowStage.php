<?php
// src/Domain/Workflow/Entity/WorkflowStage.php

namespace RaphaPublishing\Domain\Workflow\Entity;

use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowStatus;

class WorkflowStage
{
    private string $name;
    private string $description = '';
    private WorkflowStatus $requiredStatus;
    private array $roles = []; // Rôles autorisés à valider cette étape
    private array $actions = []; // Actions possibles à cette étape
    private ?int $order = null;
    private array $metadata = [];

    public function __construct(
        string $name,
        WorkflowStatus $requiredStatus,
        array $roles = []
    ) {
        $this->name = $name;
        $this->requiredStatus = $requiredStatus;
        $this->roles = $roles;
    }

    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
    public function getRequiredStatus(): WorkflowStatus { return $this->requiredStatus; }
    public function getRoles(): array { return $this->roles; }
    public function getActions(): array { return $this->actions; }
    public function getOrder(): ?int { return $this->order; }
    public function getMetadata(): array { return $this->metadata; }

    public function setDescription(string $description): void { $this->description = $description; }
    public function setActions(array $actions): void { $this->actions = $actions; }
    public function setOrder(int $order): void { $this->order = $order; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }

    public function isRoleAllowed(string $role): bool
    {
        return empty($this->roles) || in_array($role, $this->roles);
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'required_status' => $this->requiredStatus->getValue(),
            'roles' => $this->roles,
            'actions' => $this->actions,
            'order' => $this->order,
            'metadata' => $this->metadata,
        ];
    }
}