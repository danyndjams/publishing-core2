<?php
// src/Domain/Books/Exceptions/InvalidISBNException.php

namespace RaphaPublishing\Domain\Books\Exceptions;

use RaphaPublishing\Shared\Exceptions\DomainException;

class InvalidISBNException extends DomainException
{
    public function __construct(string $message = "ISBN invalide")
    {
        parent::__construct($message, 422);
    }
}