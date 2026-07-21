<?php
// src/Domain/Workflow/Events/WorkflowStarted.php

namespace RaphaPublishing\Domain\Workflow\Events;

use RaphaPublishing\Domain\Workflow\Entity\Workflow;

class WorkflowStarted
{
    private Workflow $workflow;

    public function __construct(Workflow $workflow)
    {
        $this->workflow = $workflow;
    }

    public function getWorkflow(): Workflow
    {
        return $this->workflow;
    }

    public function getWorkflowData(): array
    {
        return $this->workflow->toArray();
    }
}