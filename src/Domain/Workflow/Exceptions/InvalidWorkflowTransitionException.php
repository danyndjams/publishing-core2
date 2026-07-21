<?php
// src/Domain/Workflow/Exceptions/InvalidWorkflowTransitionException.php

namespace RaphaPublishing\Domain\Workflow\Exceptions;

use RaphaPublishing\Shared\Exceptions\DomainException;

class InvalidWorkflowTransitionException extends DomainException
{
    public function __construct(string $message = "Transition de workflow invalide")
    {
        parent::__construct($message, 422);
    }
}