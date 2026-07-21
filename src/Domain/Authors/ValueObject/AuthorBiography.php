<?php
// src/Domain/Authors/ValueObject/AuthorBiography.php

namespace RaphaPublishing\Domain\Authors\ValueObject;

class AuthorBiography
{
    private string $content;
    private ?string $excerpt = null;

    public function __construct(string $content, ?string $excerpt = null)
    {
        $this->content = trim($content);
        $this->excerpt = $excerpt ? trim($excerpt) : null;

        if (empty($this->content)) {
            throw new \InvalidArgumentException("La biographie ne peut pas être vide.");
        }
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getExcerpt(): ?string
    {
        if ($this->excerpt) {
            return $this->excerpt;
        }

        // Générer un extrait automatiquement
        return $this->generateExcerpt();
    }

    private function generateExcerpt(): string
    {
        $excerpt = strip_tags($this->content);
        
        if (strlen($excerpt) > 200) {
            $excerpt = substr($excerpt, 0, 197) . '...';
        }

        return $excerpt;
    }

    public function toArray(): array
    {
        return [
            'content' => $this->content,
            'excerpt' => $this->getExcerpt(),
        ];
    }

    public function __toString(): string
    {
        return $this->content;
    }
}