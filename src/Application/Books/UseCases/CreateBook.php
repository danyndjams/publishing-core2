<?php
// src/Application/Books/UseCases/CreateBook.php

namespace RaphaPublishing\Application\Books\UseCases;

use RaphaPublishing\Domain\Books\Entity\Book;
use RaphaPublishing\Domain\Books\ValueObject\ISBN;
use RaphaPublishing\Domain\Books\ValueObject\BookPrice;
use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Application\Books\DTO\BookData;
use RaphaPublishing\Shared\Events\EventDispatcher;

class CreateBook
{
    private BookRepositoryInterface $repository;
    private EventDispatcher $eventDispatcher;

    public function __construct(
        BookRepositoryInterface $repository,
        EventDispatcher $eventDispatcher
    ) {
        $this->repository = $repository;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function execute(BookData $data): Book
    {
        // Vérifier si l'ISBN existe déjà
        $isbn = new ISBN($data->isbn);
        $existing = $this->repository->findByIsbn($isbn);
        
        if ($existing) {
            throw new \RuntimeException("Un livre avec cet ISBN existe déjà.");
        }

        // Créer le livre
        $book = new Book($data->title, $isbn);
        
        // Mettre à jour les propriétés
        $book->update(
            subtitle: $data->subtitle,
            description: $data->description,
            authorId: $data->authorId,
            publisherId: $data->publisherId,
            price: new BookPrice($data->price ?? 0),
            pageCount: $data->pageCount ?? 0,
            language: $data->language ?? 'fr',
            coverImage: $data->coverImage,
            metadata: $data->metadata ?? [],
            tags: $data->tags ?? []
        );

        // Sauvegarder
        $savedBook = $this->repository->save($book);

        // Dispatcher les événements
        foreach ($savedBook->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return $savedBook;
    }
}