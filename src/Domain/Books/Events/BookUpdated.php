<?php
// src/Domain/Books/Events/BookUpdated.php

namespace RaphaPublishing\Domain\Books\Events;

use RaphaPublishing\Domain\Books\Entity\Book;

class BookUpdated
{
    private Book $book;

    public function __construct(Book $book)
    {
        $this->book = $book;
    }

    public function getBook(): Book
    {
        return $this->book;
    }
}