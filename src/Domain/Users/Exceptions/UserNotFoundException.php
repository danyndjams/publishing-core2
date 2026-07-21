<?php
// src/Domain/Users/Exceptions/UserNotFoundException.php

namespace RaphaPublishing\Domain\Users\Exceptions;

use RaphaPublishing\Shared\Exceptions\NotFoundException;

class UserNotFoundException extends NotFoundException
{
    public function __construct(int $id)
    {
        parent::__construct("L'utilisateur avec l'ID {$id} n'existe pas.", 404);
    }
}