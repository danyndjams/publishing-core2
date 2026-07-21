<?php
// src/Domain/Workflow/Exceptions/WorkflowNotFoundException.php

namespace RaphaPublishing\Domain\Workflow\Exceptions;

use RaphaPublishing\Shared\Exceptions\NotFoundException;

class WorkflowNotFoundException extends NotFoundException
{
    public function __construct(int $id)
    {
        parent::__construct("Le workflow avec l'ID {$id} n'existe pas.", 404);
    }
}