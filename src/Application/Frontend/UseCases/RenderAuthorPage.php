<?php
// src/Application/Frontend/UseCases/RenderAuthorPage.php

namespace RaphaPublishing\Application\Frontend\UseCases;

use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Domain\Authors\Exceptions\AuthorNotFoundException;

class RenderAuthorPage
{
    private AuthorRepositoryInterface $authorRepository;
    private BookRepositoryInterface $bookRepository;

    public function __construct(
        AuthorRepositoryInterface $authorRepository,
        BookRepositoryInterface $bookRepository
    ) {
        $this->authorRepository = $authorRepository;
        $this->bookRepository = $bookRepository;
    }

    public function execute(int $authorId): array
    {
        $author = $this->authorRepository->findById($authorId);
        if (!$author) {
            throw new AuthorNotFoundException($authorId);
        }

        // Récupérer tous les livres de l'auteur
        $books = $this->bookRepository->findByAuthor($authorId);

        // Récupérer les livres publiés
        $publishedBooks = array_filter($books, function($book) {
            return $book->getStatus()->isPublished();
        });

        // Récupérer les livres en cours
        $inProgressBooks = array_filter($books, function($book) {
            return !$book->getStatus()->isPublished() && !$book->getStatus()->isArchived();
        });

        return [
            'author' => $author,
            'books' => $books,
            'published_books' => $publishedBooks,
            'in_progress_books' => $inProgressBooks,
            'total_books' => count($books),
            'published_count' => count($publishedBooks),
        ];
    }
}