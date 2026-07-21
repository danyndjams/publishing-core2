<?php
// src/Domain/Authors/Events/AuthorCreated.php

namespace RaphaPublishing\Domain\Authors\Events;

use RaphaPublishing\Domain\Authors\Entity\Author;

class AuthorCreated
{
    private Author $author;

    public function __construct(Author $author)
    {
        $this->author = $author;
    }

    public function getAuthor(): Author
    {
        return $this->author;
    }

    public function getAuthorData(): array
    {
        return $this->author->toArray();
    }
}