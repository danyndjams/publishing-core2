<?php
// src/Infrastructure/Users/Persistence/WordpressRoleRepository.php

namespace RaphaPublishing\Infrastructure\Users\Persistence;

use RaphaPublishing\Domain\Users\Entity\Role;
use RaphaPublishing\Domain\Users\Repository\RoleRepositoryInterface;
use RaphaPublishing\Infrastructure\WordPress\BaseWordPressRepository;

class WordpressRoleRepository extends BaseWordPressRepository implements RoleRepositoryInterface
{
    protected string $tableName = 'rapha_roles';
    protected string $entityClass = Role::class;

    public function save(Role $role): Role
    {
        global $wpdb;

        $data = [
            'name' => $role->getName(),
            'slug' => $role->getSlug(),
            'description' => $role->getDescription(),
            'permissions' => json_encode($role->getPermissions()),
            'priority' => $role->getPriority(),
            'is_default' => $role->isDefault() ? 1 : 0,
            'metadata' => json_encode($role->getMetadata()),
            'updated_at' => current_time('mysql'),
        ];

        $table = $wpdb->prefix . $this->tableName;

        if ($role->getId()) {
            // Update
            $wpdb->update($table, $data, ['id' => $role->getId()]);
            $id = $role->getId();
        } else {
            // Insert
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($table, $data);
            $id = $wpdb->insert_id;
            $role->setId($id);
        }

        return $this->findById($id);
    }

    public function findById(int $id): ?Role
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

    public function findBySlug(string $slug): ?Role
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE slug = %s", $slug),
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function findAll(): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            "SELECT * FROM $table ORDER BY priority DESC, name ASC",
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findDefault(): ?Role
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $result = $wpdb->get_row(
            "SELECT * FROM $table WHERE is_default = 1 LIMIT 1",
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function delete(int $id): bool
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        return $wpdb->delete($table, ['id' => $id]) !== false;
    }

    protected function hydrate(array $data): Role
    {
        $role = new Role(
            $data['name'],
            $data['slug']
        );

        $role->setId((int)$data['id']);

        $reflection = new \ReflectionClass($role);

        foreach ($data as $key => $value) {
            $property = $this->camelize($key);

            if ($property === 'id' || $property === 'name' || $property === 'slug') {
                continue;
            }

            if ($reflection->hasProperty($property)) {
                $prop = $reflection->getProperty($property);
                $prop->setAccessible(true);

                switch ($property) {
                    case 'permissions':
                    case 'metadata':
                        $value = $value ? json_decode($value, true) : [];
                        break;
                    case 'isDefault':
                        $value = (bool)$value;
                        break;
                    case 'createdAt':
                    case 'updatedAt':
                        $value = $value ? new \DateTimeImmutable($value) : null;
                        break;
                }

                $prop->setValue($role, $value);
            }
        }

        $role->clearEvents();

        return $role;
    }

    protected function hydrateMultiple(array $data): array
    {
        $roles = [];
        foreach ($data as $row) {
            $roles[] = $this->hydrate($row);
        }
        return $roles;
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