<?php
// src/Domain/Users/Events/UserRoleChanged.php

namespace RaphaPublishing\Domain\Users\Events;

use RaphaPublishing\Domain\Users\Entity\User;

class UserRoleChanged
{
    private User $user;
    private string $role;
    private string $action;

    public function __construct(User $user, string $role, string $action)
    {
        $this->user = $user;
        $this->role = $role;
        $this->action = $action;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getAction(): string
    {
        return $this->action;
    }
}