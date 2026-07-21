<?php
// src/Application/Users/DTO/UserData.php

namespace RaphaPublishing\Application\Users\DTO;

class UserData
{
    public ?string $email = null;
    public ?string $password = null;
    public ?string $displayName = null;
    public ?string $firstName = null;
    public ?string $lastName = null;
    public ?string $type = null;
    public ?array $wpRoles = null;
    public ?array $roles = null;
    public ?array $permissions = null;
    public ?bool $activate = true;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        $dto->email = $data['email'] ?? null;
        $dto->password = $data['password'] ?? null;
        $dto->displayName = $data['display_name'] ?? null;
        $dto->firstName = $data['first_name'] ?? null;
        $dto->lastName = $data['last_name'] ?? null;
        $dto->type = $data['type'] ?? null;
        $dto->wpRoles = $data['wp_roles'] ?? null;
        $dto->roles = $data['roles'] ?? null;
        $dto->permissions = $data['permissions'] ?? null;
        $dto->activate = $data['activate'] ?? true;
        return $dto;
    }

    public function validate(): array
    {
        $errors = [];

        if (empty($this->email)) {
            $errors['email'] = "L'email est obligatoire.";
        } elseif (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "L'email n'est pas valide.";
        }

        if (empty($this->displayName)) {
            $errors['display_name'] = "Le nom d'affichage est obligatoire.";
        }

        if (empty($this->type)) {
            $errors['type'] = "Le type d'utilisateur est obligatoire.";
        }

        return $errors;
    }
}