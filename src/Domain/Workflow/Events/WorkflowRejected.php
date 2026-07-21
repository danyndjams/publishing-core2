<?php
// src/Domain/Workflow/Events/WorkflowRejected.php

namespace RaphaPublishing\Domain\Workflow\Events;

use RaphaPublishing\Domain\Workflow\Entity\Workflow;

class WorkflowRejected
{
    private Workflow $workflow;
    private string $reason;

    public function __construct(Workflow $workflow, string $reason)
    {
        $this->workflow = $workflow;
        $this->reason = $reason;
    }

    public function getWorkflow(): Workflow
    {
        return $this->workflow;
    }

    public function getReason(): string
    {
        return $this->reason;
    }
}