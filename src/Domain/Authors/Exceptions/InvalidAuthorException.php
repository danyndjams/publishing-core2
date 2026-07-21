<?php
// src/Domain/Authors/Exceptions/InvalidAuthorException.php

namespace RaphaPublishing\Domain\Authors\Exceptions;

use RaphaPublishing\Shared\Exceptions\ValidationException;

class InvalidAuthorException extends ValidationException
{
    public function __construct(string $message = "Données de l'auteur invalides")
    {
        parent::__construct($message, 422);
    }
}