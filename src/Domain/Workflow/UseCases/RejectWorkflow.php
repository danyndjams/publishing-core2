<?php
// src/Application/Workflow/UseCases/RejectWorkflow.php

namespace RaphaPublishing\Application\Workflow\UseCases;

use RaphaPublishing\Domain\Workflow\Repository\WorkflowRepositoryInterface;
use RaphaPublishing\Domain\Workflow\Exceptions\WorkflowNotFoundException;
use RaphaPublishing\Shared\Events\EventDispatcher;

class RejectWorkflow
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

    public function execute(int $id, string $reason = ''): Workflow
    {
        $workflow = $this->repository->findById($id);
        
        if (!$workflow) {
            throw new WorkflowNotFoundException($id);
        }

        $workflow->reject($reason);

        // Sauvegarder
        $savedWorkflow = $this->repository->save($workflow);

        // Dispatcher les événements
        foreach ($savedWorkflow->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return $savedWorkflow;
    }
}