<?php
// src/Domain/Authors/Exceptions/AuthorNotFoundException.php

namespace RaphaPublishing\Domain\Authors\Exceptions;

use RaphaPublishing\Shared\Exceptions\NotFoundException;

class AuthorNotFoundException extends NotFoundException
{
    public function __construct(int $id)
    {
        parent::__construct("L'auteur avec l'ID {$id} n'existe pas.", 404);
    }
}