<?php
// src/Domain/Authors/Events/AuthorArchived.php

namespace RaphaPublishing\Domain\Authors\Events;

use RaphaPublishing\Domain\Authors\Entity\Author;

class AuthorArchived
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
}