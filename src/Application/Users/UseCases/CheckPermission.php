<?php
// src/Application/Users/UseCases/CheckPermission.php

namespace RaphaPublishing\Application\Users\UseCases;

use RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface;
use RaphaPublishing\Domain\Users\Repository\RoleRepositoryInterface;
use RaphaPublishing\Domain\Users\Exceptions\PermissionDeniedException;

class CheckPermission
{
    private UserRepositoryInterface $userRepository;
    private RoleRepositoryInterface $roleRepository;

    public function __construct(
        UserRepositoryInterface $userRepository,
        RoleRepositoryInterface $roleRepository
    ) {
        $this->userRepository = $userRepository;
        $this->roleRepository = $roleRepository;
    }

    public function execute(int $userId, string $permission): bool
    {
        $user = $this->userRepository->findById($userId);
        if (!$user) {
            throw new \RuntimeException("Utilisateur non trouvé.");
        }

        // Vérifier les permissions directes
        if (in_array($permission, $user->getPermissions())) {
            return true;
        }

        // Vérifier les permissions des rôles
        $roles = $user->getRoles();
        foreach ($roles as $roleSlug) {
            $role = $this->roleRepository->findBySlug($roleSlug);
            if ($role && $role->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function checkOrFail(int $userId, string $permission): void
    {
        if (!$this->execute($userId, $permission)) {
            throw new PermissionDeniedException(
                "Vous n'avez pas la permission '{$permission}'."
            );
        }
    }

    public function checkCurrentUser(string $permission): bool
    {
        $userId = get_current_user_id();
        if (!$userId) {
            return false;
        }

        $user = $this->userRepository->findByWpUserId($userId);
        if (!$user) {
            return false;
        }

        return $this->execute($user->getId(), $permission);
    }
}