<?php
// src/Infrastructure/Notifications/Listeners/SendBookPublishedNotification.php

namespace RaphaPublishing\Infrastructure\Notifications\Listeners;

use RaphaPublishing\Domain\Books\Events\BookPublished;
use RaphaPublishing\Application\Notifications\UseCases\SendNotification;
use RaphaPublishing\Application\Notifications\DTO\NotificationData;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationChannelType;

class SendBookPublishedNotification
{
    private SendNotification $sendNotification;

    public function __construct(SendNotification $sendNotification)
    {
        $this->sendNotification = $sendNotification;
    }

    public function handle(BookPublished $event): void
    {
        $book = $event->getBook();
        $authorId = $book->getAuthorId();

        if (!$authorId) {
            return;
        }

        $data = new NotificationData();
        $data->userId = $authorId;
        $data->type = 'book_published';
        $data->title = '📚 Votre livre est publié !';
        $data->body = sprintf(
            "Félicitations ! Votre livre '%s' est maintenant publié et disponible à la vente.\n\n" .
            "ISBN: %s\n" .
            "Prix: %s\n" .
            "Date de publication: %s",
            $book->getTitle(),
            (string)$book->getIsbn(),
            $book->getPrice()->getFormatted(),
            $book->getPublicationDate()?->format('d/m/Y') ?? 'Non définie'
        );
        $data->channels = [
            NotificationChannelType::DATABASE,
            NotificationChannelType::EMAIL,
        ];
        $data->data = [
            'book_id' => $book->getId(),
            'book_title' => $book->getTitle(),
            'isbn' => (string)$book->getIsbn(),
        ];
        $data->priority = 'high';

        // Récupérer l'email de l'auteur
        // TODO: Récupérer l'email depuis le module Authors
        $data->email = $this->getAuthorEmail($authorId);

        $this->sendNotification->execute($data);
    }

    private function getAuthorEmail(int $authorId): ?string
    {
        // TODO: Implémenter la récupération de l'email depuis le module Authors
        return null;
    }
}