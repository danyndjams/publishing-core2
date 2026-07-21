<?php
// src/Application/Finance/UseCases/CalculateRoyalties.php

namespace RaphaPublishing\Application\Finance\UseCases;

use RaphaPublishing\Domain\Finance\Entity\Royalty;
use RaphaPublishing\Domain\Finance\ValueObject\Money;
use RaphaPublishing\Domain\Finance\Repository\ContractRepositoryInterface;
use RaphaPublishing\Domain\Finance\Repository\RoyaltyRepositoryInterface;
use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Infrastructure\Finance\Services\RoyaltyCalculator;
use RaphaPublishing\Infrastructure\Finance\Services\TaxCalculator;
use RaphaPublishing\Infrastructure\Finance\Integrations\WooCommerceSalesFetcher;
use RaphaPublishing\Shared\Events\EventDispatcher;
use RaphaPublishing\Shared\Logger\LoggerInterface;

class CalculateRoyalties
{
    private ContractRepositoryInterface $contractRepository;
    private RoyaltyRepositoryInterface $royaltyRepository;
    private BookRepositoryInterface $bookRepository;
    private RoyaltyCalculator $royaltyCalculator;
    private TaxCalculator $taxCalculator;
    private WooCommerceSalesFetcher $salesFetcher;
    private EventDispatcher $eventDispatcher;
    private LoggerInterface $logger;

    public function __construct(
        ContractRepositoryInterface $contractRepository,
        RoyaltyRepositoryInterface $royaltyRepository,
        BookRepositoryInterface $bookRepository,
        RoyaltyCalculator $royaltyCalculator,
        TaxCalculator $taxCalculator,
        WooCommerceSalesFetcher $salesFetcher,
        EventDispatcher $eventDispatcher,
        LoggerInterface $logger
    ) {
        $this->contractRepository = $contractRepository;
        $this->royaltyRepository = $royaltyRepository;
        $this->bookRepository = $bookRepository;
        $this->royaltyCalculator = $royaltyCalculator;
        $this->taxCalculator = $taxCalculator;
        $this->salesFetcher = $salesFetcher;
        $this->eventDispatcher = $eventDispatcher;
        $this->logger = $logger;
    }

    public function execute(string $period, ?int $bookId = null): array
    {
        $results = [];
        $contracts = [];

        if ($bookId) {
            // Calculer pour un livre spécifique
            $contract = $this->contractRepository->findByBook($bookId);
            if ($contract && $contract->getStatus()->isActive()) {
                $contracts = [$contract];
            }
        } else {
            // Calculer pour tous les contrats actifs
            $contracts = $this->contractRepository->findActive();
        }

        foreach ($contracts as $contract) {
            try {
                $book = $this->bookRepository->findById($contract->getBookId());
                if (!$book) {
                    continue;
                }

                // Récupérer les ventes pour la période
                $sales = $this->salesFetcher->getSalesForBook(
                    $book->getId(),
                    $period
                );

                if ($sales['total'] <= 0) {
                    $results[] = [
                        'contract_id' => $contract->getId(),
                        'book_id' => $book->getId(),
                        'book_title' => $book->getTitle(),
                        'sales_count' => 0,
                        'royalty_amount' => 0,
                        'status' => 'no_sales',
                    ];
                    continue;
                }

                // Calculer la redevance
                $royaltyAmount = $this->royaltyCalculator->calculate(
                    $contract,
                    $sales['total_amount'],
                    $sales['quantity']
                );

                // Calculer les taxes
                $taxWithheld = $this->taxCalculator->calculateWithholding(
                    $book->getAuthorId(),
                    $royaltyAmount
                );

                // Créer la redevance
                $royalty = new Royalty(
                    $contract->getId(),
                    $book->getId(),
                    $book->getAuthorId(),
                    new Money($royaltyAmount, 'EUR'),
                    $period,
                    $sales['quantity'],
                    new Money($sales['total_amount'], 'EUR')
                );

                $royalty->setTaxWithheld(new Money($taxWithheld, 'EUR'));

                // Sauvegarder
                $savedRoyalty = $this->royaltyRepository->save($royalty);

                // Dispatcher les événements
                foreach ($savedRoyalty->getEvents() as $event) {
                    $this->eventDispatcher->dispatch($event);
                }

                $results[] = [
                    'contract_id' => $contract->getId(),
                    'book_id' => $book->getId(),
                    'book_title' => $book->getTitle(),
                    'royalty_id' => $savedRoyalty->getId(),
                    'sales_count' => $sales['quantity'],
                    'sales_total' => $sales['total_amount'],
                    'royalty_amount' => $royaltyAmount,
                    'tax_withheld' => $taxWithheld,
                    'net_amount' => $royaltyAmount - $taxWithheld,
                    'status' => 'success',
                ];

                $this->logger->info('Redevances calculées', [
                    'book_id' => $book->getId(),
                    'period' => $period,
                    'royalty_id' => $savedRoyalty->getId(),
                    'amount' => $royaltyAmount,
                ]);

            } catch (\Exception $e) {
                $this->logger->error('Erreur de calcul des redevances', [
                    'contract_id' => $contract->getId(),
                    'error' => $e->getMessage(),
                ]);

                $results[] = [
                    'contract_id' => $contract->getId(),
                    'book_id' => $contract->getBookId(),
                    'status' => 'error',
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }
}