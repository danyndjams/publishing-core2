<?php
// src/Application/Authors/UseCases/UpdateAuthor.php

namespace RaphaPublishing\Application\Authors\UseCases;

use RaphaPublishing\Domain\Authors\Entity\Author;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorName;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorBiography;
use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Domain\Authors\Exceptions\AuthorNotFoundException;
use RaphaPublishing\Application\Authors\DTO\AuthorData;
use RaphaPublishing\Shared\Events\EventDispatcher;

class UpdateAuthor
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

    public function execute(int $id, AuthorData $data): Author
    {
        $author = $this->repository->findById($id);
        
        if (!$author) {
            throw new AuthorNotFoundException($id);
        }

        // Créer les value objects si fournis
        $name = null;
        if ($data->firstName && $data->lastName) {
            $name = new AuthorName(
                $data->firstName,
                $data->lastName,
                $data->middleName,
                $data->prefix,
                $data->suffix
            );
        }

        $biography = null;
        if ($data->biography) {
            $biography = new AuthorBiography(
                $data->biography,
                $data->biographyExcerpt
            );
        }

        $author->update(
            name: $name,
            biography: $biography,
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

        $savedAuthor = $this->repository->save($author);

        // Dispatcher les événements
        foreach ($savedAuthor->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        return $savedAuthor;
    }
}