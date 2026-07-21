<?php
// src/Application/Authors/UseCases/ArchiveAuthor.php

namespace RaphaPublishing\Application\Authors\UseCases;

use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Domain\Authors\Exceptions\AuthorNotFoundException;
use RaphaPublishing\Shared\Events\EventDispatcher;

class ArchiveAuthor
{
    private AuthorRepositoryInterface $repository;
    private EventDispatcher $eventDispatcher;

    public function __construct(
        AuthorRepositoryInterface $repository,
        EventDispatcher $eventDispatcher
    ) {
        $this->repository = $repository;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function execute(int $id): bool
    {
        $author = $this->repository->findById($id);
        
        if (!$author) {
            throw new AuthorNotFoundException($id);
        }

        $author->archive();
        $this->repository->save($author);

        // Dispatcher les événements
        foreach ($author->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return true;
    }
}