<?php
// src/Domain/Users/Entity/Role.php

namespace RaphaPublishing\Domain\Users\Entity;

use RaphaPublishing\Shared\Entity\BaseEntity;

class Role extends BaseEntity
{
    private ?int $id = null;
    private string $name;
    private string $slug;
    private string $description = '';
    private array $permissions = [];
    private int $priority = 0;
    private bool $isDefault = false;
    private array $metadata = [];

    public function __construct(string $name, string $slug)
    {
        $this->name = $name;
        $this->slug = $slug;
        $this->createdAt = new \DateTimeImmutable();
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
        return in_array($permission, $this->permissions);
    }

    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }

    public function hasAllPermissions(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getSlug(): string { return $this->slug; }
    public function getDescription(): string { return $this->description; }
    public function getPermissions(): array { return $this->permissions; }
    public function getPriority(): int { return $this->priority; }
    public function isDefault(): bool { return $this->isDefault; }
    public function getMetadata(): array { return $this->metadata; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setPriority(int $priority): void { $this->priority = $priority; }
    public function setIsDefault(bool $isDefault): void { $this->isDefault = $isDefault; }
    public function setMetadata(array $metadata): void { $this->metadata = $metadata; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'permissions' => $this->permissions,
            'priority' => $this->priority,
            'is_default' => $this->isDefault,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}