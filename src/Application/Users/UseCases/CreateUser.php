<?php
// src/Application/Users/UseCases/CreateUser.php

namespace RaphaPublishing\Application\Users\UseCases;

use RaphaPublishing\Domain\Users\Entity\User;
use RaphaPublishing\Domain\Users\ValueObject\UserType;
use RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface;
use RaphaPublishing\Application\Users\DTO\UserData;
use RaphaPublishing\Shared\Events\EventDispatcher;

class CreateUser
{
    private UserRepositoryInterface $repository;
    private EventDispatcher $eventDispatcher;

    public function __construct(
        UserRepositoryInterface $repository,
        EventDispatcher $eventDispatcher
    ) {
        $this->repository = $repository;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function execute(UserData $data): User
    {
        // Vérifier si l'utilisateur existe déjà
        $existing = $this->repository->findByEmail($data->email);
        if ($existing) {
            throw new \RuntimeException("Un utilisateur avec cet email existe déjà.");
        }

        // Créer l'utilisateur WordPress
        $wpUserId = wp_insert_user([
            'user_login' => $data->email,
            'user_email' => $data->email,
            'user_pass' => $data->password ?? wp_generate_password(),
            'display_name' => $data->displayName,
            'first_name' => $data->firstName ?? '',
            'last_name' => $data->lastName ?? '',
        ]);

        if (is_wp_error($wpUserId)) {
            throw new \RuntimeException("Erreur lors de la création de l'utilisateur WordPress: " . $wpUserId->get_error_message());
        }

        // Créer l'utilisateur RAPHA
        $user = new User(
            $wpUserId,
            $data->email,
            $data->displayName,
            new UserType($data->type)
        );

        // Ajouter les rôles WordPress par défaut
        if (!empty($data->wpRoles)) {
            $wpUser = get_userdata($wpUserId);
            if ($wpUser) {
                foreach ($data->wpRoles as $role) {
                    $wpUser->add_role($role);
                }
            }
        }

        // Ajouter les rôles RAPHA
        if (!empty($data->roles)) {
            foreach ($data->roles as $role) {
                $user->addRole($role);
            }
        }

        // Ajouter les permissions
        if (!empty($data->permissions)) {
            foreach ($data->permissions as $permission) {
                $user->addPermission($permission);
            }
        }

        // Activer automatiquement si demandé
        if ($data->activate) {
            $user->activate();
        }

        // Sauvegarder
        $savedUser = $this->repository->save($user);

        // Dispatcher les événements
        foreach ($savedUser->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return $savedUser;
    }
}