<?php
// src/Domain/Users/Exceptions/RoleNotFoundException.php

namespace RaphaPublishing\Domain\Users\Exceptions;

use RaphaPublishing\Shared\Exceptions\NotFoundException;

class RoleNotFoundException extends NotFoundException
{
    public function __construct(string $slug)
    {
        parent::__construct("Le rôle '{$slug}' n'existe pas.", 404);
    }
}