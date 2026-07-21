<?php
// src/Infrastructure/Authors/Persistence/WordpressAuthorRepository.php

namespace RaphaPublishing\Infrastructure\Authors\Persistence;

use RaphaPublishing\Domain\Authors\Entity\Author;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorName;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorStatus;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorBiography;
use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Infrastructure\WordPress\BaseWordPressRepository;

class WordpressAuthorRepository extends BaseWordPressRepository implements AuthorRepositoryInterface
{
    protected string $tableName = 'rapha_authors';
    protected string $entityClass = Author::class;

    public function save(Author $author): Author
    {
        global $wpdb;

        $data = [
            'first_name' => $author->getName()->getFirstName(),
            'last_name' => $author->getName()->getLastName(),
            'middle_name' => $author->getName()->getMiddleName(),
            'prefix' => $author->getName()->getPrefix(),
            'suffix' => $author->getName()->getSuffix(),
            'biography' => $author->getBiography()->getContent(),
            'biography_excerpt' => $author->getBiography()->getExcerpt(),
            'status' => $author->getStatus()->getValue(),
            'email' => $author->getEmail(),
            'phone' => $author->getPhone(),
            'website' => $author->getWebsite(),
            'avatar' => $author->getAvatar(),
            'social_links' => json_encode($author->getSocialLinks()),
            'specialties' => json_encode($author->getSpecialties()),
            'metadata' => json_encode($author->getMetadata()),
            'user_id' => $author->getUserId(),
            'birth_date' => $author->getBirthDate()?->format('Y-m-d'),
            'nationality' => $author->getNationality(),
            'updated_at' => current_time('mysql'),
        ];

        $table = $wpdb->prefix . $this->tableName;

        if ($author->getId()) {
            // Update
            $wpdb->update($table, $data, ['id' => $author->getId()]);
            $id = $author->getId();
        } else {
            // Insert
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($table, $data);
            $id = $wpdb->insert_id;
            $author->setId($id);
        }

        return $this->findById($id);
    }

    public function findById(int $id): ?Author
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

    public function findByEmail(string $email): ?Author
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

    public function findByUserId(int $userId): ?Author
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE user_id = %d", $userId),
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function findByName(string $name): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE 
                first_name LIKE %s OR 
                last_name LIKE %s OR 
                CONCAT(first_name, ' ', last_name) LIKE %s
                ORDER BY last_name ASC",
                '%' . $wpdb->esc_like($name) . '%',
                '%' . $wpdb->esc_like($name) . '%',
                '%' . $wpdb->esc_like($name) . '%'
            ),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findByStatus(string $status): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE status = %s ORDER BY last_name ASC", $status),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findActive(): array
    {
        return $this->findByStatus(AuthorStatus::ACTIVE);
    }

    public function findAll(int $page = 1, int $perPage = 20): array
    {
        global $wpdb;

        $offset = ($page - 1) * $perPage;
        $table = $wpdb->prefix . $this->tableName;

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table ORDER BY last_name ASC, first_name ASC LIMIT %d OFFSET %d",
                $perPage,
                $offset
            ),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function search(string $query): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $like = '%' . $wpdb->esc_like($query) . '%';

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE 
                first_name LIKE %s OR 
                last_name LIKE %s OR 
                email LIKE %s OR 
                biography LIKE %s
                ORDER BY last_name ASC",
                $like, $like, $like, $like
            ),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function delete(int $id): bool
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        return $wpdb->delete($table, ['id' => $id]) !== false;
    }

    public function count(array $filters = []): int
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $where = '1=1';

        if (!empty($filters['status'])) {
            $where .= $wpdb->prepare(" AND status = %s", $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = '%' . $wpdb->esc_like($filters['search']) . '%';
            $where .= $wpdb->prepare(
                " AND (first_name LIKE %s OR last_name LIKE %s OR email LIKE %s)",
                $search, $search, $search
            );
        }

        return (int)$wpdb->get_var("SELECT COUNT(*) FROM $table WHERE $where");
    }

    protected function hydrate(array $data): Author
    {
        $name = new AuthorName(
            $data['first_name'],
            $data['last_name'],
            $data['middle_name'] ?: null,
            $data['prefix'] ?: null,
            $data['suffix'] ?: null
        );

        $biography = new AuthorBiography(
            $data['biography'],
            $data['biography_excerpt'] ?: null
        );

        $author = new Author($name, $biography);
        $author->setId((int)$data['id']);
        
        // Utiliser une reflection pour mettre à jour les propriétés
        $reflection = new \ReflectionClass($author);
        
        foreach ($data as $key => $value) {
            $property = $this->camelize($key);
            
            if ($property === 'id' || $property === 'name' || $property === 'biography') {
                continue;
            }

            if ($reflection->hasProperty($property)) {
                $prop = $reflection->getProperty($property);
                $prop->setAccessible(true);
                
                switch ($property) {
                    case 'status':
                        $value = new AuthorStatus($value);
                        break;
                    case 'socialLinks':
                    case 'specialties':
                    case 'metadata':
                        $value = $value ? json_decode($value, true) : [];
                        break;
                    case 'birthDate':
                        $value = $value ? new \DateTimeImmutable($value) : null;
                        break;
                    case 'createdAt':
                    case 'updatedAt':
                        $value = new \DateTimeImmutable($value);
                        break;
                }
                
                $prop->setValue($author, $value);
            }
        }

        // Clear events après hydratation
        $author->clearEvents();

        return $author;
    }

    protected function hydrateMultiple(array $data): array
    {
        $authors = [];
        foreach ($data as $row) {
            $authors[] = $this->hydrate($row);
        }
        return $authors;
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