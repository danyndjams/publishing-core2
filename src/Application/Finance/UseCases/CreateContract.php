<?php
// src/Application/Finance/UseCases/CreateContract.php

namespace RaphaPublishing\Application\Finance\UseCases;

use RaphaPublishing\Domain\Finance\Entity\Contract;
use RaphaPublishing\Domain\Finance\ValueObject\Money;
use RaphaPublishing\Domain\Finance\ValueObject\RoyaltyRate;
use RaphaPublishing\Domain\Finance\ValueObject\RoyaltyType;
use RaphaPublishing\Domain\Finance\ValueObject\ContractStatus;
use RaphaPublishing\Domain\Finance\Repository\ContractRepositoryInterface;
use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Application\Finance\DTO\ContractData;
use RaphaPublishing\Shared\Events\EventDispatcher;

class CreateContract
{
    private ContractRepositoryInterface $contractRepository;
    private BookRepositoryInterface $bookRepository;
    private AuthorRepositoryInterface $authorRepository;
    private EventDispatcher $eventDispatcher;

    public function __construct(
        ContractRepositoryInterface $contractRepository,
        BookRepositoryInterface $bookRepository,
        AuthorRepositoryInterface $authorRepository,
        EventDispatcher $eventDispatcher
    ) {
        $this->contractRepository = $contractRepository;
        $this->bookRepository = $bookRepository;
        $this->authorRepository = $authorRepository;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function execute(ContractData $data): Contract
    {
        // Vérifier que le livre existe
        $book = $this->bookRepository->findById($data->bookId);
        if (!$book) {
            throw new \RuntimeException("Le livre n'existe pas.");
        }

        // Vérifier que l'auteur existe
        $author = $this->authorRepository->findById($data->authorId);
        if (!$author) {
            throw new \RuntimeException("L'auteur n'existe pas.");
        }

        // Vérifier qu'il n'y a pas déjà un contrat actif pour ce livre
        $existingContract = $this->contractRepository->findByBook($data->bookId);
        if ($existingContract && $existingContract->getStatus()->isActive()) {
            throw new \RuntimeException("Un contrat actif existe déjà pour ce livre.");
        }

        // Créer le contrat
        $royaltyType = new RoyaltyType($data->royaltyType);
        $royaltyRate = new RoyaltyRate(
            $data->royaltyRate,
            $royaltyType,
            $data->royaltyTiers ?? []
        );

        $advancePayment = new Money($data->advancePayment ?? 0, $data->currency ?? 'EUR');

        $contract = new Contract(
            $data->authorId,
            $data->bookId,
            $royaltyRate,
            $advancePayment,
            $data->territories,
            $data->formats
        );

        // Si le contrat doit être en attente de signature
        if ($data->status === ContractStatus::PENDING_SIGNATURE) {
            $contract->setStatus(new ContractStatus(ContractStatus::PENDING_SIGNATURE));
        }

        // Ajouter des clauses
        if (!empty($data->clauses)) {
            $contract->setClauses($data->clauses);
        }

        // Ajouter des métadonnées
        if (!empty($data->metadata)) {
            $contract->setMetadata($data->metadata);
        }

        // Sauvegarder
        $savedContract = $this->contractRepository->save($contract);

        // Dispatcher les événements
        foreach ($savedContract->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return $savedContract;
    }
}