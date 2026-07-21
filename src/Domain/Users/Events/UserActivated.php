<?php
// src/Domain/Users/Events/UserActivated.php

namespace RaphaPublishing\Domain\Users\Events;

use RaphaPublishing\Domain\Users\Entity\User;

class UserActivated
{
    private User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function getUser(): User
    {
        return $this->user;
    }
}