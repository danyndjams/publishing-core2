<?php
// src/Domain/Users/Events/UserCreated.php

namespace RaphaPublishing\Domain\Users\Events;

use RaphaPublishing\Domain\Users\Entity\User;

class UserCreated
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

    public function getUserData(): array
    {
        return $this->user->toArray();
    }
}