<?php
// src/Application/Books/UseCases/PublishBook.php

namespace RaphaPublishing\Application\Books\UseCases;

use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Domain\Books\Exceptions\BookNotFoundException;
use RaphaPublishing\Shared\Events\EventDispatcher;

class PublishBook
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

    public function execute(int $id): bool
    {
        $book = $this->repository->findById($id);
        
        if (!$book) {
            throw new BookNotFoundException($id);
        }

        $book->publish();
        $this->repository->save($book);

        // Dispatcher les événements
        foreach ($book->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return true;
    }
}