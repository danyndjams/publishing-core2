<?php
// src/Application/Users/UseCases/AssignRole.php

namespace RaphaPublishing\Application\Users\UseCases;

use RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface;
use RaphaPublishing\Domain\Users\Repository\RoleRepositoryInterface;
use RaphaPublishing\Domain\Users\Exceptions\UserNotFoundException;
use RaphaPublishing\Domain\Users\Events\UserRoleChanged;
use RaphaPublishing\Shared\Events\EventDispatcher;

class AssignRole
{
    private UserRepositoryInterface $userRepository;
    private RoleRepositoryInterface $roleRepository;
    private EventDispatcher $eventDispatcher;

    public function __construct(
        UserRepositoryInterface $userRepository,
        RoleRepositoryInterface $roleRepository,
        EventDispatcher $eventDispatcher
    ) {
        $this->userRepository = $userRepository;
        $this->roleRepository = $roleRepository;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function execute(int $userId, string $roleSlug): bool
    {
        $user = $this->userRepository->findById($userId);
        if (!$user) {
            throw new UserNotFoundException($userId);
        }

        $role = $this->roleRepository->findBySlug($roleSlug);
        if (!$role) {
            throw new \RuntimeException("Le rôle '{$roleSlug}' n'existe pas.");
        }

        $user->addRole($roleSlug);
        $this->userRepository->save($user);

        // Dispatcher l'événement
        $this->eventDispatcher->dispatch(new UserRoleChanged($user, $roleSlug, 'assigned'));

        return true;
    }
}