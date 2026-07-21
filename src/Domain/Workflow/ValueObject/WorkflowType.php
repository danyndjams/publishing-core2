<?php
// src/Domain/Workflow/ValueObject/WorkflowType.php

namespace RaphaPublishing\Domain\Workflow\ValueObject;

class WorkflowType
{
    public const BOOK_SUBMISSION = 'book_submission';
    public const BOOK_REVIEW = 'book_review';
    public const BOOK_PRODUCTION = 'book_production';
    public const BOOK_PUBLICATION = 'book_publication';
    public const ARTICLE_SUBMISSION = 'article_submission';
    public const ARTICLE_REVIEW = 'article_review';
    public const CONTRACT_APPROVAL = 'contract_approval';
    public const ROYALTY_CALCULATION = 'royalty_calculation';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le type '{$value}' n'est pas valide.");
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
            self::BOOK_SUBMISSION => 'Soumission de livre',
            self::BOOK_REVIEW => 'Relecture de livre',
            self::BOOK_PRODUCTION => 'Production de livre',
            self::BOOK_PUBLICATION => 'Publication de livre',
            self::ARTICLE_SUBMISSION => 'Soumission d\'article',
            self::ARTICLE_REVIEW => 'Relecture d\'article',
            self::CONTRACT_APPROVAL => 'Approbation de contrat',
            self::ROYALTY_CALCULATION => 'Calcul des redevances',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public static function getAll(): array
    {
        return [
            self::BOOK_SUBMISSION,
            self::BOOK_REVIEW,
            self::BOOK_PRODUCTION,
            self::BOOK_PUBLICATION,
            self::ARTICLE_SUBMISSION,
            self::ARTICLE_REVIEW,
            self::CONTRACT_APPROVAL,
            self::ROYALTY_CALCULATION,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}