<?php
// src/Application/Books/UseCases/UpdateBook.php

namespace RaphaPublishing\Application\Books\UseCases;

use RaphaPublishing\Domain\Books\Entity\Book;
use RaphaPublishing\Domain\Books\ValueObject\BookPrice;
use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Domain\Books\Exceptions\BookNotFoundException;
use RaphaPublishing\Application\Books\DTO\BookData;
use RaphaPublishing\Shared\Events\EventDispatcher;

class UpdateBook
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

    public function execute(int $id, BookData $data): Book
    {
        $book = $this->repository->findById($id);
        
        if (!$book) {
            throw new BookNotFoundException($id);
        }

        $book->update(
            title: $data->title,
            subtitle: $data->subtitle,
            description: $data->description,
            authorId: $data->authorId,
            publisherId: $data->publisherId,
            price: $data->price !== null ? new BookPrice($data->price) : null,
            pageCount: $data->pageCount,
            language: $data->language,
            coverImage: $data->coverImage,
            metadata: $data->metadata,
            tags: $data->tags
        );

        $savedBook = $this->repository->save($book);

        // Dispatcher les événements
        foreach ($savedBook->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return $savedBook;
    }
}