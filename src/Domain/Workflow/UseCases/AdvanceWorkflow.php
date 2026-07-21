<?php
// src/Application/Workflow/UseCases/AdvanceWorkflow.php

namespace RaphaPublishing\Application\Workflow\UseCases;

use RaphaPublishing\Domain\Workflow\Repository\WorkflowRepositoryInterface;
use RaphaPublishing\Domain\Workflow\Exceptions\WorkflowNotFoundException;
use RaphaPublishing\Domain\Workflow\Exceptions\InvalidWorkflowTransitionException;
use RaphaPublishing\Shared\Events\EventDispatcher;

class AdvanceWorkflow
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

    public function execute(int $id): Workflow
    {
        $workflow = $this->repository->findById($id);
        
        if (!$workflow) {
            throw new WorkflowNotFoundException($id);
        }

        if ($workflow->getStatus()->isTerminal()) {
            throw new InvalidWorkflowTransitionException(
                "Le workflow est déjà terminé ou annulé."
            );
        }

        // Avancer au prochain stage
        $workflow->advanceToNextStage();

        // Sauvegarder
        $savedWorkflow = $this->repository->save($workflow);

        // Dispatcher les événements
        foreach ($savedWorkflow->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return $savedWorkflow;
    }
}