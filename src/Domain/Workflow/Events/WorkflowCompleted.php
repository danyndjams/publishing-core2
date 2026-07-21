<?php
// src/Domain/Workflow/Events/WorkflowCompleted.php

namespace RaphaPublishing\Domain\Workflow\Events;

use RaphaPublishing\Domain\Workflow\Entity\Workflow;

class WorkflowCompleted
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
}