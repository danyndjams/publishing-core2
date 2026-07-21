<?php
// src/Application/Authors/UseCases/CreateAuthor.php

namespace RaphaPublishing\Application\Authors\UseCases;

use RaphaPublishing\Domain\Authors\Entity\Author;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorName;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorBiography;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorStatus;
use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Application\Authors\DTO\AuthorData;
use RaphaPublishing\Shared\Events\EventDispatcher;

class CreateAuthor
{
    private AuthorRepositoryInterface $repository;
    private EventDispatcher $eventDispatcher;

    public function __construct(
        AuthorRepositoryInterface $repository,
        EventDispatcher $eventDispatcher
    ) {
        $this->repository = $repository;
        $this->eventDispatcher = $eventDispatcher;
    }

    public function execute(AuthorData $data): Author
    {
        // Vérifier si l'email existe déjà
        if ($data->email) {
            $existing = $this->repository->findByEmail($data->email);
            if ($existing) {
                throw new \RuntimeException("Un auteur avec cet email existe déjà.");
            }
        }

        // Créer les value objects
        $name = new AuthorName(
            $data->firstName,
            $data->lastName,
            $data->middleName,
            $data->prefix,
            $data->suffix
        );

        $biography = new AuthorBiography(
            $data->biography ?? '',
            $data->biographyExcerpt
        );

        // Créer l'auteur
        $author = new Author($name, $biography);

        // Mettre à jour les propriétés
        $author->update(
            email: $data->email,
            phone: $data->phone,
            website: $data->website,
            avatar: $data->avatar,
            socialLinks: $data->socialLinks,
            specialties: $data->specialties,
            metadata: $data->metadata,
            birthDate: $data->birthDate ? new \DateTimeImmutable($data->birthDate) : null,
            nationality: $data->nationality
        );

        // Si l'auteur doit être directement actif
        if ($data->status === AuthorStatus::ACTIVE) {
            $author->activate();
        }

        // Sauvegarder
        $savedAuthor = $this->repository->save($author);

        // Dispatcher les événements
        foreach ($savedAuthor->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return $savedAuthor;
    }
}