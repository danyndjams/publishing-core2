<?php
// src/Application/Frontend/UseCases/RenderBookDetail.php

namespace RaphaPublishing\Application\Frontend\UseCases;

use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Domain\Finance\Repository\ContractRepositoryInterface;
use RaphaPublishing\Domain\Books\Exceptions\BookNotFoundException;

class RenderBookDetail
{
    private BookRepositoryInterface $bookRepository;
    private AuthorRepositoryInterface $authorRepository;
    private ContractRepositoryInterface $contractRepository;

    public function __construct(
        BookRepositoryInterface $bookRepository,
        AuthorRepositoryInterface $authorRepository,
        ContractRepositoryInterface $contractRepository
    ) {
        $this->bookRepository = $bookRepository;
        $this->authorRepository = $authorRepository;
        $this->contractRepository = $contractRepository;
    }

    public function execute(int $bookId): array
    {
        $book = $this->bookRepository->findById($bookId);
        if (!$book) {
            throw new BookNotFoundException($bookId);
        }

        // Récupérer l'auteur
        $author = null;
        if ($book->getAuthorId()) {
            $author = $this->authorRepository->findById($book->getAuthorId());
        }

        // Récupérer les livres du même auteur
        $authorBooks = [];
        if ($book->getAuthorId()) {
            $authorBooks = $this->bookRepository->findByAuthor($book->getAuthorId());
            // Exclure le livre courant
            $authorBooks = array_filter($authorBooks, function($b) use ($bookId) {
                return $b->getId() !== $bookId;
            });
            // Limiter à 4
            $authorBooks = array_slice($authorBooks, 0, 4);
        }

        // Récupérer le contrat
        $contract = null;
        if ($book->getId()) {
            $contract = $this->contractRepository->findByBook($book->getId());
        }

        // Récupérer les métadonnées
        $metadata = $book->getMetadata();
        $tags = $book->getTags();

        return [
            'book' => $book,
            'author' => $author,
            'author_books' => $authorBooks,
            'contract' => $contract,
            'metadata' => $metadata,
            'tags' => $tags,
            'related_books' => $this->getRelatedBooks($book),
        ];
    }

    private function getRelatedBooks($book): array
    {
        // Récupérer les livres par tags ou catégories similaires
        $tags = $book->getTags();
        if (empty($tags)) {
            return [];
        }

        // TODO: Implémenter la recherche par tags
        return [];
    }
}