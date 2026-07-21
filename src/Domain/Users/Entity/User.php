<?php
// src/Domain/Users/Entity/User.php

namespace RaphaPublishing\Domain\Users\Entity;

use RaphaPublishing\Domain\Users\ValueObject\UserStatus;
use RaphaPublishing\Domain\Users\ValueObject\UserType;
use RaphaPublishing\Domain\Users\Events\UserCreated;
use RaphaPublishing\Domain\Users\Events\UserActivated;
use RaphaPublishing\Domain\Users\Events\UserDeactivated;
use RaphaPublishing\Shared\Entity\BaseEntity;

class User extends BaseEntity
{
    private ?int $id = null;
    private int $wpUserId;
    private string $email;
    private string $displayName;
    private UserType $type;
    private UserStatus $status;
    private array $roles = [];
    private array $permissions = [];
    private array $metadata = [];
    private ?\DateTimeImmutable $lastLogin = null;
    private ?\DateTimeImmutable $activatedAt = null;

    public function __construct(
        int $wpUserId,
        string $email,
        string $displayName,
        UserType $type
    ) {
        $this->wpUserId = $wpUserId;
        $this->email = $email;
        $this->displayName = $displayName;
        $this->type = $type;
        $this->status = new UserStatus(UserStatus::PENDING);
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new UserCreated($this));
    }

    public function activate(): void
    {
        if ($this->status->isActive()) {
            return;
        }

        $this->status = new UserStatus(UserStatus::ACTIVE);
        $this->activatedAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new UserActivated($this));
    }

    public function deactivate(string $reason = ''): void
    {
        if ($this->status->getValue() === UserStatus::INACTIVE) {
            return;
        }

        $this->status = new UserStatus(UserStatus::INACTIVE);
        $this->metadata['deactivation_reason'] = $reason;
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new UserDeactivated($this));
    }

    public function suspend(string $reason = ''): void
    {
        if ($this->status->getValue() === UserStatus::SUSPENDED) {
            return;
        }

        $this->status = new UserStatus(UserStatus::SUSPENDED);
        $this->metadata['suspension_reason'] = $reason;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function addRole(string $role): void
    {
        if (!in_array($role, $this->roles)) {
            $this->roles[] = $role;
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function removeRole(string $role): void
    {
        $this->roles = array_filter($this->roles, function($r) use ($role) {
            return $r !== $role;
        });
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function addPermission(string $permission): void
    {
        if (!in_array($permission, $this->permissions)) {
            $this->permissions[] = $permission;
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function removePermission(string $permission): void
    {
        $this->permissions = array_filter($this->permissions, function($p) use ($permission) {
            return $p !== $permission;
        });
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function hasPermission(string $permission): bool
    {
        // Vérifier les permissions directes
        if (in_array($permission, $this->permissions)) {
            return true;
        }

        // Vérifier les permissions des rôles
        foreach ($this->roles as $roleName) {
            $role = $this->getRole($roleName);
            if ($role && $role->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    private function getRole(string $roleName): ?Role
    {
        // Cette méthode sera implémentée dans le repository
        return null;
    }

    public function updateLastLogin(): void
    {
        $this->lastLogin = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getWpUserId(): int { return $this->wpUserId; }
    public function getEmail(): string { return $this->email; }
    public function getDisplayName(): string { return $this->displayName; }
    public function getType(): UserType { return $this->type; }
    public function getStatus(): UserStatus { return $this->status; }
    public function getRoles(): array { return $this->roles; }
    public function getPermissions(): array { return $this->permissions; }
    public function getMetadata(): array { return $this->metadata; }
    public function getLastLogin(): ?\DateTimeImmutable { return $this->lastLogin; }
    public function getActivatedAt(): ?\DateTimeImmutable { return $this->activatedAt; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setDisplayName(string $displayName): void { $this->displayName = $displayName; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'wp_user_id' => $this->wpUserId,
            'email' => $this->email,
            'display_name' => $this->displayName,
            'type' => $this->type->getValue(),
            'type_label' => $this->type->getLabel(),
            'status' => $this->status->getValue(),
            'status_label' => $this->status->getLabel(),
            'status_color' => $this->status->getColor(),
            'roles' => $this->roles,
            'permissions' => $this->permissions,
            'metadata' => $this->metadata,
            'last_login' => $this->lastLogin?->format('Y-m-d H:i:s'),
            'activated_at' => $this->activatedAt?->format('Y-m-d H:i:s'),
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}