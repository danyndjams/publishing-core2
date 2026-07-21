<?php
// src/Application/Frontend/UseCases/RenderBookCatalog.php

namespace RaphaPublishing\Application\Frontend\UseCases;

use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Application\Frontend\DTO\FrontendData;

class RenderBookCatalog
{
    private BookRepositoryInterface $bookRepository;
    private AuthorRepositoryInterface $authorRepository;

    public function __construct(
        BookRepositoryInterface $bookRepository,
        AuthorRepositoryInterface $authorRepository
    ) {
        $this->bookRepository = $bookRepository;
        $this->authorRepository = $authorRepository;
    }

    public function execute(array $params = []): array
    {
        $page = (int)($params['page'] ?? 1);
        $perPage = (int)($params['per_page'] ?? 12);
        $status = $params['status'] ?? 'published';
        $search = $params['search'] ?? '';
        $authorId = $params['author_id'] ?? null;
        $sort = $params['sort'] ?? 'newest';

        // Construire les filtres
        $filters = ['status' => $status];
        if ($authorId) {
            $filters['author_id'] = $authorId;
        }

        // Récupérer les livres
        $books = $this->bookRepository->findAll($page, $perPage);
        $total = $this->bookRepository->count($filters);

        // Enrichir avec les auteurs
        $booksWithAuthors = [];
        foreach ($books as $book) {
            $author = null;
            if ($book->getAuthorId()) {
                $author = $this->authorRepository->findById($book->getAuthorId());
            }

            $booksWithAuthors[] = [
                'book' => $book,
                'author' => $author,
            ];
        }

        // Récupérer les auteurs pour les filtres
        $authors = $this->authorRepository->findActive();

        return [
            'books' => $booksWithAuthors,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage),
            'authors' => $authors,
            'filters' => [
                'status' => $status,
                'author_id' => $authorId,
                'search' => $search,
                'sort' => $sort,
            ],
        ];
    }
}