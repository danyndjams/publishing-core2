<?php
// src/Domain/Users/Exceptions/PermissionDeniedException.php

namespace RaphaPublishing\Domain\Users\Exceptions;

use RaphaPublishing\Shared\Exceptions\DomainException;

class PermissionDeniedException extends DomainException
{
    public function __construct(string $message = "Permission refusée", int $code = 403)
    {
        parent::__construct($message, $code);
    }
}