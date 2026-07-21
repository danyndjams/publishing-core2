<?php
// src/Domain/Books/Events/BookPublished.php

namespace RaphaPublishing\Domain\Books\Events;

use RaphaPublishing\Domain\Books\Entity\Book;

class BookPublished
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