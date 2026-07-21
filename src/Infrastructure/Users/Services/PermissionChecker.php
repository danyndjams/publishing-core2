<?php
// src/Infrastructure/Users/Services/PermissionChecker.php

namespace RaphaPublishing\Infrastructure\Users\Services;

use RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface;
use RaphaPublishing\Domain\Users\Repository\RoleRepositoryInterface;

class PermissionChecker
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

    /**
     * Vérifie si un utilisateur a une permission
     */
    public function check(int $userId, string $permission): bool
    {
        $user = $this->userRepository->findByWpUserId($userId);
        if (!$user) {
            return false;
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

    /**
     * Vérifie si un utilisateur a une permission avec wildcard (*)
     * Exemple: book.* autorise book.create, book.read, etc.
     */
    public function checkWithWildcard(int $userId, string $permission): bool
    {
        // Vérifier d'abord la permission exacte
        if ($this->check($userId, $permission)) {
            return true;
        }

        // Vérifier avec wildcard
        $parts = explode('.', $permission);
        $category = $parts[0] ?? '';
        
        if (!empty($category)) {
            $wildcardPermission = $category . '.*';
            if ($this->check($userId, $wildcardPermission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Vérifie si l'utilisateur courant a une permission
     */
    public function checkCurrentUser(string $permission): bool
    {
        $userId = get_current_user_id();
        if (!$userId) {
            return false;
        }

        return $this->check($userId, $permission);
    }

    /**
     * Vérifie si l'utilisateur courant a une permission avec wildcard
     */
    public function checkCurrentUserWithWildcard(string $permission): bool
    {
        $userId = get_current_user_id();
        if (!$userId) {
            return false;
        }

        return $this->checkWithWildcard($userId, $permission);
    }

    /**
     * Vérifie et lance une exception si la permission est refusée
     */
    public function checkOrFail(int $userId, string $permission): void
    {
        if (!$this->check($userId, $permission)) {
            throw new \Exception("Permission refusée: {$permission}");
        }
    }

    /**
     * Vérifie si un utilisateur a un rôle
     */
    public function hasRole(int $userId, string $roleSlug): bool
    {
        $user = $this->userRepository->findByWpUserId($userId);
        if (!$user) {
            return false;
        }

        return in_array($roleSlug, $user->getRoles());
    }

    /**
     * Vérifie si l'utilisateur courant a un rôle
     */
    public function currentUserHasRole(string $roleSlug): bool
    {
        $userId = get_current_user_id();
        if (!$userId) {
            return false;
        }

        return $this->hasRole($userId, $roleSlug);
    }

    /**
     * Récupère toutes les permissions d'un utilisateur
     */
    public function getAllPermissions(int $userId): array
    {
        $user = $this->userRepository->findByWpUserId($userId);
        if (!$user) {
            return [];
        }

        $permissions = $user->getPermissions();

        // Ajouter les permissions des rôles
        $roles = $user->getRoles();
        foreach ($roles as $roleSlug) {
            $role = $this->roleRepository->findBySlug($roleSlug);
            if ($role) {
                $permissions = array_merge($permissions, $role->getPermissions());
            }
        }

        return array_unique($permissions);
    }
}