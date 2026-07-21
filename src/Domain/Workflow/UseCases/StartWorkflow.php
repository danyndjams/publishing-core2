<?php
// src/Application/Workflow/UseCases/StartWorkflow.php

namespace RaphaPublishing\Application\Workflow\UseCases;

use RaphaPublishing\Domain\Workflow\Entity\Workflow;
use RaphaPublishing\Domain\Workflow\Entity\WorkflowStage;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowType;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowPriority;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowStatus;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowDeadline;
use RaphaPublishing\Domain\Workflow\Repository\WorkflowRepositoryInterface;
use RaphaPublishing\Application\Workflow\DTO\WorkflowData;
use RaphaPublishing\Shared\Events\EventDispatcher;

class StartWorkflow
{
    private WorkflowRepositoryInterface $repository;
    private EventDispatcher $eventDispatcher;

    public function __construct(
        WorkflowRepositoryInterface $repository,
        EventDispatcher $eventDispatcher
    ) {
        $this->repository = $repository;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function execute(WorkflowData $data): Workflow
    {
        // Créer le workflow
        $workflow = new Workflow(
            $data->name,
            new WorkflowType($data->type),
            $data->priority ? new WorkflowPriority($data->priority) : null
        );

        $workflow->setDescription($data->description);
        $workflow->setEntityId($data->entityId);
        $workflow->setEntityType($data->entityType);
        $workflow->setCreatedBy($data->createdBy);

        // Ajouter les étapes
        if (!empty($data->stages)) {
            foreach ($data->stages as $stageData) {
                $stage = new WorkflowStage(
                    $stageData['name'],
                    new WorkflowStatus($stageData['required_status']),
                    $stageData['roles'] ?? []
                );
                $stage->setDescription($stageData['description'] ?? '');
                $stage->setActions($stageData['actions'] ?? []);
                $workflow->addStage($stage);
            }
        }

        // Définir la deadline
        if ($data->dueDate) {
            $deadline = new WorkflowDeadline(
                null,
                new \DateTimeImmutable($data->dueDate),
                $data->estimatedHours ?? 0
            );
            $workflow->setDeadline($deadline);
        }

        // Démarrer le workflow
        if ($data->startImmediately) {
            $workflow->start($data->assignedTo);
        }

        // Sauvegarder
        $savedWorkflow = $this->repository->save($workflow);

        // Dispatcher les événements
        foreach ($savedWorkflow->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return $savedWorkflow;
    }
}