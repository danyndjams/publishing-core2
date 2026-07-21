<?php
// src/Domain/Workflow/Events/WorkflowStageChanged.php

namespace RaphaPublishing\Domain\Workflow\Events;

use RaphaPublishing\Domain\Workflow\Entity\Workflow;
use RaphaPublishing\Domain\Workflow\Entity\WorkflowStage;

class WorkflowStageChanged
{
    private Workflow $workflow;
    private ?WorkflowStage $newStage;

    public function __construct(Workflow $workflow, ?WorkflowStage $newStage)
    {
        $this->workflow = $workflow;
        $this->newStage = $newStage;
    }

    public function getWorkflow(): Workflow
    {
        return $this->workflow;
    }

    public function getNewStage(): ?WorkflowStage
    {
        return $this->newStage;
    }
}