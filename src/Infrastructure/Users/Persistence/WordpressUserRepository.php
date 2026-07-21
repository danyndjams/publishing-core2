<?php
// src/Infrastructure/Users/Persistence/WordpressUserRepository.php

namespace RaphaPublishing\Infrastructure\Users\Persistence;

use RaphaPublishing\Domain\Users\Entity\User;
use RaphaPublishing\Domain\Users\ValueObject\UserStatus;
use RaphaPublishing\Domain\Users\ValueObject\UserType;
use RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface;
use RaphaPublishing\Infrastructure\WordPress\BaseWordPressRepository;

class WordpressUserRepository extends BaseWordPressRepository implements UserRepositoryInterface
{
    protected string $tableName = 'rapha_users';
    protected string $entityClass = User::class;

    public function save(User $user): User
    {
        global $wpdb;

        $data = [
            'wp_user_id' => $user->getWpUserId(),
            'email' => $user->getEmail(),
            'display_name' => $user->getDisplayName(),
            'type' => $user->getType()->getValue(),
            'status' => $user->getStatus()->getValue(),
            'roles' => json_encode($user->getRoles()),
            'permissions' => json_encode($user->getPermissions()),
            'metadata' => json_encode($user->getMetadata()),
            'last_login' => $user->getLastLogin()?->format('Y-m-d H:i:s'),
            'activated_at' => $user->getActivatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => current_time('mysql'),
        ];

        $table = $wpdb->prefix . $this->tableName;

        if ($user->getId()) {
            // Update
            $wpdb->update($table, $data, ['id' => $user->getId()]);
            $id = $user->getId();
        } else {
            // Insert
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($table, $data);
            $id = $wpdb->insert_id;
            $user->setId($id);
        }

        // Mettre à jour la table des rôles utilisateur
        $this->updateUserRoles($user);

        return $this->findById($id);
    }

    public function findById(int $id): ?User
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id),
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function findByWpUserId(int $wpUserId): ?User
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE wp_user_id = %d", $wpUserId),
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function findByEmail(string $email): ?User
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE email = %s", $email),
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function findByType(string $type): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE type = %s ORDER BY display_name ASC", $type),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findByStatus(string $status): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE status = %s ORDER BY display_name ASC", $status),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findActive(): array
    {
        return $this->findByStatus(UserStatus::ACTIVE);
    }

    public function findAll(int $page = 1, int $perPage = 20): array
    {
        global $wpdb;

        $offset = ($page - 1) * $perPage;
        $table = $wpdb->prefix . $this->tableName;

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table ORDER BY display_name ASC LIMIT %d OFFSET %d",
                $perPage,
                $offset
            ),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function delete(int $id): bool
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        
        // Récupérer l'utilisateur pour avoir le wp_user_id
        $user = $this->findById($id);
        if ($user) {
            // Supprimer les rôles utilisateur
            $rolesTable = $wpdb->prefix . 'rapha_user_roles';
            $wpdb->delete($rolesTable, ['user_id' => $id]);
        }

        return $wpdb->delete($table, ['id' => $id]) !== false;
    }

    public function count(array $filters = []): int
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $where = '1=1';

        if (!empty($filters['type'])) {
            $where .= $wpdb->prepare(" AND type = %s", $filters['type']);
        }

        if (!empty($filters['status'])) {
            $where .= $wpdb->prepare(" AND status = %s", $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = '%' . $wpdb->esc_like($filters['search']) . '%';
            $where .= $wpdb->prepare(
                " AND (display_name LIKE %s OR email LIKE %s)",
                $search,
                $search
            );
        }

        return (int)$wpdb->get_var("SELECT COUNT(*) FROM $table WHERE $where");
    }

    public function findWithRole(string $role): array
    {
        global $wpdb;

        $userTable = $wpdb->prefix . $this->tableName;
        $rolesTable = $wpdb->prefix . 'rapha_user_roles';

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT u.* FROM $userTable u
                INNER JOIN $rolesTable ur ON u.id = ur.user_id
                WHERE ur.role_slug = %s
                ORDER BY u.display_name ASC",
                $role
            ),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    private function updateUserRoles(User $user): void
    {
        global $wpdb;

        $rolesTable = $wpdb->prefix . 'rapha_user_roles';
        $userId = $user->getId();

        if (!$userId) {
            return;
        }

        // Supprimer les anciens rôles
        $wpdb->delete($rolesTable, ['user_id' => $userId]);

        // Ajouter les nouveaux rôles
        foreach ($user->getRoles() as $roleSlug) {
            $wpdb->insert($rolesTable, [
                'user_id' => $userId,
                'role_slug' => $roleSlug,
                'assigned_at' => current_time('mysql'),
            ]);
        }
    }

    protected function hydrate(array $data): User
    {
        // Créer l'utilisateur
        $user = new User(
            (int)$data['wp_user_id'],
            $data['email'],
            $data['display_name'],
            new UserType($data['type'])
        );

        $user->setId((int)$data['id']);

        // Utiliser Reflection pour setter les propriétés
        $reflection = new \ReflectionClass($user);

        foreach ($data as $key => $value) {
            $property = $this->camelize($key);

            if ($property === 'id' || $property === 'wpUserId' || $property === 'email' || $property === 'displayName' || $property === 'type') {
                continue;
            }

            if ($reflection->hasProperty($property)) {
                $prop = $reflection->getProperty($property);
                $prop->setAccessible(true);

                switch ($property) {
                    case 'status':
                        $value = new UserStatus($value);
                        break;
                    case 'roles':
                    case 'permissions':
                    case 'metadata':
                        $value = $value ? json_decode($value, true) : [];
                        break;
                    case 'lastLogin':
                    case 'activatedAt':
                    case 'createdAt':
                    case 'updatedAt':
                        $value = $value ? new \DateTimeImmutable($value) : null;
                        break;
                }

                $prop->setValue($user, $value);
            }
        }

        // Charger les rôles depuis la table des rôles utilisateur
        $this->loadUserRoles($user);

        // Clear events après hydratation
        $user->clearEvents();

        return $user;
    }

    private function loadUserRoles(User $user): void
    {
        global $wpdb;

        $userId = $user->getId();
        if (!$userId) {
            return;
        }

        $rolesTable = $wpdb->prefix . 'rapha_user_roles';
        $results = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT role_slug FROM $rolesTable WHERE user_id = %d",
                $userId
            )
        );

        if (!empty($results)) {
            $reflection = new \ReflectionClass($user);
            $prop = $reflection->getProperty('roles');
            $prop->setAccessible(true);
            $prop->setValue($user, $results);
        }
    }

    protected function hydrateMultiple(array $data): array
    {
        $users = [];
        foreach ($data as $row) {
            $users[] = $this->hydrate($row);
        }
        return $users;
    }

    protected function camelize(string $string): string
    {
        $parts = explode('_', $string);
        $result = array_shift($parts);
        foreach ($parts as $part) {
            $result .= ucfirst($part);
        }
        return $result;
    }
}