<?php
// src/Domain/Frontend/ValueObject/PageType.php

namespace RaphaPublishing\Domain\Frontend\ValueObject;

class PageType
{
    public const CATALOG = 'catalog';
    public const BOOK_DETAIL = 'book_detail';
    public const AUTHOR_PAGE = 'author_page';
    public const SEARCH = 'search';
    public const ABOUT = 'about';
    public const CONTACT = 'contact';
    public const HOME = 'home';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le type de page '{$value}' n'est pas valide.");
        }
        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getLabel(): string
    {
        $labels = [
            self::CATALOG => 'Catalogue',
            self::BOOK_DETAIL => 'Détail du livre',
            self::AUTHOR_PAGE => 'Page auteur',
            self::SEARCH => 'Recherche',
            self::ABOUT => 'À propos',
            self::CONTACT => 'Contact',
            self::HOME => 'Accueil',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getTemplate(): string
    {
        $templates = [
            self::CATALOG => 'page-book-catalog.php',
            self::BOOK_DETAIL => 'page-book-detail.php',
            self::AUTHOR_PAGE => 'page-author.php',
            self::SEARCH => 'page-search.php',
            self::ABOUT => 'page-about.php',
            self::CONTACT => 'page-contact.php',
            self::HOME => 'page-home.php',
        ];

        return $templates[$this->value] ?? 'page.php';
    }

    public static function getAll(): array
    {
        return [
            self::CATALOG,
            self::BOOK_DETAIL,
            self::AUTHOR_PAGE,
            self::SEARCH,
            self::ABOUT,
            self::CONTACT,
            self::HOME,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}