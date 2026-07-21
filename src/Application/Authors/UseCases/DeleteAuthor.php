<?php
// src/Application/Authors/UseCases/DeleteAuthor.php

namespace RaphaPublishing\Application\Authors\UseCases;

use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Domain\Authors\Exceptions\AuthorNotFoundException;

class DeleteAuthor
{
    private AuthorRepositoryInterface $repository;

    public function __construct(AuthorRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(int $id): bool
    {
        $author = $this->repository->findById($id);
        
        if (!$author) {
            throw new AuthorNotFoundException($id);
        }

        return $this->repository->delete($id);
    }
}