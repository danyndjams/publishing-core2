<?php
// src/Domain/Analytics/ValueObject/MetricType.php

namespace RaphaPublishing\Domain\Analytics\ValueObject;

class MetricType
{
    // Sales metrics
    public const SALES_TOTAL = 'sales_total';
    public const SALES_COUNT = 'sales_count';
    public const REVENUE_TOTAL = 'revenue_total';
    public const AVERAGE_ORDER_VALUE = 'average_order_value';
    
    // Book metrics
    public const BOOKS_TOTAL = 'books_total';
    public const BOOKS_PUBLISHED = 'books_published';
    public const BOOKS_IN_PRODUCTION = 'books_in_production';
    public const BOOKS_REVIEWED = 'books_reviewed';
    public const BOOKS_REJECTED = 'books_rejected';
    
    // Author metrics
    public const AUTHORS_TOTAL = 'authors_total';
    public const AUTHORS_ACTIVE = 'authors_active';
    public const AUTHORS_NEW = 'authors_new';
    public const TOP_AUTHORS = 'top_authors';
    
    // Workflow metrics
    public const WORKFLOWS_TOTAL = 'workflows_total';
    public const WORKFLOWS_COMPLETED = 'workflows_completed';
    public const WORKFLOWS_PENDING = 'workflows_pending';
    public const WORKFLOWS_OVERDUE = 'workflows_overdue';
    public const AVERAGE_WORKFLOW_DURATION = 'average_workflow_duration';
    
    // Finance metrics
    public const ROYALTIES_TOTAL = 'royalties_total';
    public const ROYALTIES_PAID = 'royalties_paid';
    public const ROYALTIES_PENDING = 'royalties_pending';
    public const CONTRACTS_TOTAL = 'contracts_total';
    public const CONTRACTS_ACTIVE = 'contracts_active';

    private string $value;

    public function __construct(string $value)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("Le type de métrique '{$value}' n'est pas valide.");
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
            self::SALES_TOTAL => 'Total des ventes',
            self::SALES_COUNT => 'Nombre de ventes',
            self::REVENUE_TOTAL => 'Revenu total',
            self::AVERAGE_ORDER_VALUE => 'Panier moyen',
            self::BOOKS_TOTAL => 'Total des livres',
            self::BOOKS_PUBLISHED => 'Livres publiés',
            self::BOOKS_IN_PRODUCTION => 'Livres en production',
            self::BOOKS_REVIEWED => 'Livres relus',
            self::BOOKS_REJECTED => 'Livres rejetés',
            self::AUTHORS_TOTAL => 'Total des auteurs',
            self::AUTHORS_ACTIVE => 'Auteurs actifs',
            self::AUTHORS_NEW => 'Nouveaux auteurs',
            self::TOP_AUTHORS => 'Meilleurs auteurs',
            self::WORKFLOWS_TOTAL => 'Total des workflows',
            self::WORKFLOWS_COMPLETED => 'Workflows terminés',
            self::WORKFLOWS_PENDING => 'Workflows en attente',
            self::WORKFLOWS_OVERDUE => 'Workflows en retard',
            self::AVERAGE_WORKFLOW_DURATION => 'Durée moyenne des workflows',
            self::ROYALTIES_TOTAL => 'Total des redevances',
            self::ROYALTIES_PAID => 'Redevances payées',
            self::ROYALTIES_PENDING => 'Redevances en attente',
            self::CONTRACTS_TOTAL => 'Total des contrats',
            self::CONTRACTS_ACTIVE => 'Contrats actifs',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getCategory(): string
    {
        $categories = [
            self::SALES_TOTAL => 'sales',
            self::SALES_COUNT => 'sales',
            self::REVENUE_TOTAL => 'sales',
            self::AVERAGE_ORDER_VALUE => 'sales',
            self::BOOKS_TOTAL => 'books',
            self::BOOKS_PUBLISHED => 'books',
            self::BOOKS_IN_PRODUCTION => 'books',
            self::BOOKS_REVIEWED => 'books',
            self::BOOKS_REJECTED => 'books',
            self::AUTHORS_TOTAL => 'authors',
            self::AUTHORS_ACTIVE => 'authors',
            self::AUTHORS_NEW => 'authors',
            self::TOP_AUTHORS => 'authors',
            self::WORKFLOWS_TOTAL => 'workflows',
            self::WORKFLOWS_COMPLETED => 'workflows',
            self::WORKFLOWS_PENDING => 'workflows',
            self::WORKFLOWS_OVERDUE => 'workflows',
            self::AVERAGE_WORKFLOW_DURATION => 'workflows',
            self::ROYALTIES_TOTAL => 'finance',
            self::ROYALTIES_PAID => 'finance',
            self::ROYALTIES_PENDING => 'finance',
            self::CONTRACTS_TOTAL => 'finance',
            self::CONTRACTS_ACTIVE => 'finance',
        ];

        return $categories[$this->value] ?? 'other';
    }

    public function getIcon(): string
    {
        $icons = [
            self::SALES_TOTAL => '📊',
            self::SALES_COUNT => '📈',
            self::REVENUE_TOTAL => '💰',
            self::AVERAGE_ORDER_VALUE => '🛒',
            self::BOOKS_TOTAL => '📚',
            self::BOOKS_PUBLISHED => '📖',
            self::BOOKS_IN_PRODUCTION => '✍️',
            self::BOOKS_REVIEWED => '✅',
            self::BOOKS_REJECTED => '❌',
            self::AUTHORS_TOTAL => '👥',
            self::AUTHORS_ACTIVE => '👤',
            self::AUTHORS_NEW => '🌟',
            self::TOP_AUTHORS => '🏆',
            self::WORKFLOWS_TOTAL => '🔄',
            self::WORKFLOWS_COMPLETED => '🏁',
            self::WORKFLOWS_PENDING => '⏳',
            self::WORKFLOWS_OVERDUE => '⚠️',
            self::AVERAGE_WORKFLOW_DURATION => '⏱️',
            self::ROYALTIES_TOTAL => '💶',
            self::ROYALTIES_PAID => '💳',
            self::ROYALTIES_PENDING => '⏰',
            self::CONTRACTS_TOTAL => '📄',
            self::CONTRACTS_ACTIVE => '✍️',
        ];

        return $icons[$this->value] ?? '📊';
    }

    public static function getAll(): array
    {
        return [
            self::SALES_TOTAL,
            self::SALES_COUNT,
            self::REVENUE_TOTAL,
            self::AVERAGE_ORDER_VALUE,
            self::BOOKS_TOTAL,
            self::BOOKS_PUBLISHED,
            self::BOOKS_IN_PRODUCTION,
            self::BOOKS_REVIEWED,
            self::BOOKS_REJECTED,
            self::AUTHORS_TOTAL,
            self::AUTHORS_ACTIVE,
            self::AUTHORS_NEW,
            self::TOP_AUTHORS,
            self::WORKFLOWS_TOTAL,
            self::WORKFLOWS_COMPLETED,
            self::WORKFLOWS_PENDING,
            self::WORKFLOWS_OVERDUE,
            self::AVERAGE_WORKFLOW_DURATION,
            self::ROYALTIES_TOTAL,
            self::ROYALTIES_PAID,
            self::ROYALTIES_PENDING,
            self::CONTRACTS_TOTAL,
            self::CONTRACTS_ACTIVE,
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}