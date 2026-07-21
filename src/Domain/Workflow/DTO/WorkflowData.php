<?php
// src/Application/Workflow/DTO/WorkflowData.php

namespace RaphaPublishing\Application\Workflow\DTO;

class WorkflowData
{
    public ?string $name = null;
    public ?string $description = null;
    public ?string $type = null;
    public ?string $priority = null;
    public ?int $entityId = null;
    public ?string $entityType = null;
    public ?int $createdBy = null;
    public ?int $assignedTo = null;
    public ?string $dueDate = null;
    public ?int $estimatedHours = null;
    public ?bool $startImmediately = false;
    public ?array $stages = null;
    public ?array $metadata = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        
        $dto->name = $data['name'] ?? null;
        $dto->description = $data['description'] ?? null;
        $dto->type = $data['type'] ?? null;
        $dto->priority = $data['priority'] ?? null;
        $dto->entityId = $data['entity_id'] ?? null;
        $dto->entityType = $data['entity_type'] ?? null;
        $dto->createdBy = $data['created_by'] ?? null;
        $dto->assignedTo = $data['assigned_to'] ?? null;
        $dto->dueDate = $data['due_date'] ?? null;
        $dto->estimatedHours = $data['estimated_hours'] ?? null;
        $dto->startImmediately = $data['start_immediately'] ?? false;
        $dto->stages = $data['stages'] ?? null;
        $dto->metadata = $data['metadata'] ?? null;
        
        return $dto;
    }

    public function validate(): array
    {
        $errors = [];

        if (empty($this->name)) {
            $errors['name'] = 'Le nom du workflow est obligatoire.';
        }

        if (empty($this->type)) {
            $errors['type'] = 'Le type de workflow est obligatoire.';
        }

        if (empty($this->entityId)) {
            $errors['entity_id'] = "L'entité associée est obligatoire.";
        }

        if (empty($this->entityType)) {
            $errors['entity_type'] = "Le type d'entité est obligatoire.";
        }

        if (empty($this->createdBy)) {
            $errors['created_by'] = "Le créateur est obligatoire.";
        }

        if (!empty($this->dueDate)) {
            $date = \DateTime::createFromFormat('Y-m-d H:i:s', $this->dueDate);
            if (!$date) {
                $errors['due_date'] = 'La date d\'échéance n\'est pas valide (format YYYY-MM-DD HH:MM:SS).';
            }
        }

        return $errors;
    }
}