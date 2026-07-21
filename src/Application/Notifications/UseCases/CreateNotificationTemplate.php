<?php
// src/Application/Notifications/UseCases/CreateNotificationTemplate.php

namespace RaphaPublishing\Application\Notifications\UseCases;

use RaphaPublishing\Domain\Notifications\Entity\NotificationTemplate;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationType;
use RaphaPublishing\Domain\Notifications\ValueObject\NotificationChannelType;
use RaphaPublishing\Domain\Notifications\Repository\NotificationTemplateRepositoryInterface;
use RaphaPublishing\Application\Notifications\DTO\NotificationTemplateData;

class CreateNotificationTemplate
{
    private NotificationTemplateRepositoryInterface $repository;

    public function __construct(NotificationTemplateRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(NotificationTemplateData $data): NotificationTemplate
    {
        // Vérifier si un template existe déjà pour ce type et canal
        $existing = $this->repository->findByTypeAndChannel($data->type, $data->channel);
        if ($existing) {
            throw new \RuntimeException("Un template existe déjà pour ce type et canal.");
        }

        $template = new NotificationTemplate(
            $data->name,
            new NotificationType($data->type),
            new NotificationChannelType($data->channel),
            $data->subject,
            $data->body,
            $data->bodyHtml ?? ''
        );

        if ($data->variables) {
            $template->setVariables($data->variables);
        }

        if ($data->metadata) {
            $template->setMetadata($data->metadata);
        }

        if (isset($data->isActive)) {
            $template->setIsActive($data->isActive);
        }

        return $this->repository->save($template);
    }
}