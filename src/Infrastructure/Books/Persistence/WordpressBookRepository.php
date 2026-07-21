<?php
// src/Infrastructure/Books/Persistence/WordpressBookRepository.php

namespace RaphaPublishing\Infrastructure\Books\Persistence;

use RaphaPublishing\Domain\Books\Entity\Book;
use RaphaPublishing\Domain\Books\ValueObject\ISBN;
use RaphaPublishing\Domain\Books\ValueObject\BookStatus;
use RaphaPublishing\Domain\Books\ValueObject\BookPrice;
use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Domain\Books\Exceptions\BookNotFoundException;
use RaphaPublishing\Infrastructure\WordPress\BaseWordPressRepository;

class WordpressBookRepository extends BaseWordPressRepository implements BookRepositoryInterface
{
    protected string $tableName = 'rapha_books';
    protected string $entityClass = Book::class;

    public function save(Book $book): Book
    {
        global $wpdb;

        $data = [
            'title' => $book->getTitle(),
            'subtitle' => $book->getSubtitle(),
            'isbn' => (string)$book->getIsbn(),
            'description' => $book->getDescription(),
            'author_id' => $book->getAuthorId(),
            'publisher_id' => $book->getPublisherId(),
            'status' => $book->getStatus()->getValue(),
            'price' => $book->getPrice()->getAmount(),
            'currency' => $book->getPrice()->getCurrency(),
            'page_count' => $book->getPageCount(),
            'language' => $book->getLanguage(),
            'cover_image' => $book->getCoverImage(),
            'publication_date' => $book->getPublicationDate()?->format('Y-m-d H:i:s'),
            'submission_date' => $book->getSubmissionDate()?->format('Y-m-d H:i:s'),
            'metadata' => json_encode($book->getMetadata()),
            'tags' => json_encode($book->getTags()),
            'updated_at' => current_time('mysql'),
        ];

        $table = $wpdb->prefix . $this->tableName;

        if ($book->getId()) {
            // Update
            $wpdb->update($table, $data, ['id' => $book->getId()]);
            $id = $book->getId();
        } else {
            // Insert
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($table, $data);
            $id = $wpdb->insert_id;
            $book->setId($id);
        }

        return $this->findById($id);
    }

    public function findById(int $id): ?Book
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

    public function findByIsbn(ISBN $isbn): ?Book
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE isbn = %s", (string)$isbn),
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function findByAuthor(int $authorId): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE author_id = %d ORDER BY created_at DESC", $authorId),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findByStatus(string $status): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE status = %s ORDER BY created_at DESC", $status),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findPublished(): array
    {
        return $this->findByStatus(BookStatus::PUBLISHED);
    }

    public function findAll(int $page = 1, int $perPage = 20): array
    {
        global $wpdb;

        $offset = ($page - 1) * $perPage;
        $table = $wpdb->prefix . $this->tableName;

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table ORDER BY created_at DESC LIMIT %d OFFSET %d",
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

        if (!empty($filters['author_id'])) {
            $where .= $wpdb->prepare(" AND author_id = %d", $filters['author_id']);
        }

        return (int)$wpdb->get_var("SELECT COUNT(*) FROM $table WHERE $where");
    }

    protected function hydrate(array $data): Book
    {
        $book = new Book($data['title'], new ISBN($data['isbn']));
        $book->setId((int)$data['id']);
        
        // Utiliser une reflection pour mettre à jour les propriétés
        $reflection = new \ReflectionClass($book);
        
        foreach ($data as $key => $value) {
            $property = $this->camelize($key);
            
            if ($property === 'id' || $property === 'title' || $property === 'isbn') {
                continue;
            }

            if ($reflection->hasProperty($property)) {
                $prop = $reflection->getProperty($property);
                $prop->setAccessible(true);
                
                switch ($property) {
                    case 'status':
                        $value = new BookStatus($value);
                        break;
                    case 'price':
                        $value = new BookPrice((float)$value, $data['currency'] ?? 'EUR');
                        break;
                    case 'metadata':
                    case 'tags':
                        $value = $value ? json_decode($value, true) : [];
                        break;
                    case 'publicationDate':
                    case 'submissionDate':
                        $value = $value ? new \DateTimeImmutable($value) : null;
                        break;
                    case 'createdAt':
                    case 'updatedAt':
                        $value = new \DateTimeImmutable($value);
                        break;
                }
                
                $prop->setValue($book, $value);
            }
        }

        // Clear events après hydratation
        $book->clearEvents();

        return $book;
    }

    protected function hydrateMultiple(array $data): array
    {
        $books = [];
        foreach ($data as $row) {
            $books[] = $this->hydrate($row);
        }
        return $books;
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

public function findWithAuthor(int $id): ?array
{
    global $wpdb;
    
    $booksTable = $wpdb->prefix . $this->tableName;
    $authorsTable = $wpdb->prefix . 'rapha_authors';
    
    $result = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT b.*, a.first_name, a.last_name, a.email as author_email 
            FROM $booksTable b
            LEFT JOIN $authorsTable a ON b.author_id = a.id
            WHERE b.id = %d",
            $id
        ),
        ARRAY_A
    );
    
    return $result;
}