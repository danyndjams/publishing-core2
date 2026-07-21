<?php
// src/Domain/Books/Events/BookCreated.php

namespace RaphaPublishing\Domain\Books\Events;

use RaphaPublishing\Domain\Books\Entity\Book;

class BookCreated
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

    public function getBookData(): array
    {
        return $this->book->toArray();
    }
}