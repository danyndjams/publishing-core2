<?php
// src/Domain/Authors/Entity/Author.php

namespace RaphaPublishing\Domain\Authors\Entity;

use RaphaPublishing\Domain\Authors\ValueObject\AuthorName;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorStatus;
use RaphaPublishing\Domain\Authors\ValueObject\AuthorBiography;
use RaphaPublishing\Domain\Authors\Events\AuthorCreated;
use RaphaPublishing\Domain\Authors\Events\AuthorUpdated;
use RaphaPublishing\Domain\Authors\Events\AuthorArchived;
use RaphaPublishing\Domain\Authors\Exceptions\InvalidAuthorException;
use RaphaPublishing\Shared\Entity\BaseEntity;

class Author extends BaseEntity
{
    private ?int $id = null;
    private AuthorName $name;
    private AuthorBiography $biography;
    private AuthorStatus $status;
    private ?string $email = null;
    private ?string $phone = null;
    private ?string $website = null;
    private ?string $avatar = null;
    private array $socialLinks = [];
    private array $specialties = [];
    private array $metadata = [];
    private ?int $userId = null; // Référence à l'utilisateur WordPress
    private ?\DateTimeImmutable $birthDate = null;
    private ?string $nationality = null;

    public function __construct(AuthorName $name, AuthorBiography $biography)
    {
        $this->name = $name;
        $this->biography = $biography;
        $this->status = new AuthorStatus(AuthorStatus::PENDING);
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();

        $this->recordEvent(new AuthorCreated($this));
    }

    public function update(
        ?AuthorName $name = null,
        ?AuthorBiography $biography = null,
        ?string $email = null,
        ?string $phone = null,
        ?string $website = null,
        ?string $avatar = null,
        ?array $socialLinks = null,
        ?array $specialties = null,
        ?array $metadata = null,
        ?\DateTimeImmutable $birthDate = null,
        ?string $nationality = null
    ): void {
        $updated = false;

        if ($name !== null && !$name->equals($this->name)) {
            $this->name = $name;
            $updated = true;
        }

        if ($biography !== null && (string)$biography !== (string)$this->biography) {
            $this->biography = $biography;
            $updated = true;
        }

        if ($email !== null && $email !== $this->email) {
            $this->email = $email;
            $updated = true;
        }

        if ($phone !== null && $phone !== $this->phone) {
            $this->phone = $phone;
            $updated = true;
        }

        if ($website !== null && $website !== $this->website) {
            $this->website = $website;
            $updated = true;
        }

        if ($avatar !== null && $avatar !== $this->avatar) {
            $this->avatar = $avatar;
            $updated = true;
        }

        if ($socialLinks !== null && $socialLinks !== $this->socialLinks) {
            $this->socialLinks = $socialLinks;
            $updated = true;
        }

        if ($specialties !== null && $specialties !== $this->specialties) {
            $this->specialties = $specialties;
            $updated = true;
        }

        if ($metadata !== null && $metadata !== $this->metadata) {
            $this->metadata = $metadata;
            $updated = true;
        }

        if ($birthDate !== null && $birthDate !== $this->birthDate) {
            $this->birthDate = $birthDate;
            $updated = true;
        }

        if ($nationality !== null && $nationality !== $this->nationality) {
            $this->nationality = $nationality;
            $updated = true;
        }

        if ($updated) {
            $this->updatedAt = new \DateTimeImmutable();
            $this->recordEvent(new AuthorUpdated($this));
        }
    }

    public function changeStatus(AuthorStatus $newStatus): void
    {
        $oldStatus = $this->status;
        $this->status = $this->status->transitionTo($newStatus);

        if ($newStatus->isArchived()) {
            $this->recordEvent(new AuthorArchived($this));
        }

        $this->updatedAt = new \DateTimeImmutable();
    }

    public function activate(): void
    {
        if ($this->status->isActive()) {
            return;
        }

        $this->changeStatus(new AuthorStatus(AuthorStatus::ACTIVE));
    }

    public function archive(): void
    {
        if ($this->status->isArchived()) {
            return;
        }

        $this->changeStatus(new AuthorStatus(AuthorStatus::ARCHIVED));
    }

    public function suspend(): void
    {
        if ($this->status->getValue() === AuthorStatus::SUSPENDED) {
            return;
        }

        $this->changeStatus(new AuthorStatus(AuthorStatus::SUSPENDED));
    }

    public function getFullName(): string
    {
        return $this->name->getFullName();
    }

    public function getDisplayName(): string
    {
        return $this->name->getDisplayName();
    }

    public function getInitials(): string
    {
        return $this->name->getInitials();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getName(): AuthorName { return $this->name; }
    public function getBiography(): AuthorBiography { return $this->biography; }
    public function getStatus(): AuthorStatus { return $this->status; }
    public function getEmail(): ?string { return $this->email; }
    public function getPhone(): ?string { return $this->phone; }
    public function getWebsite(): ?string { return $this->website; }
    public function getAvatar(): ?string { return $this->avatar; }
    public function getSocialLinks(): array { return $this->socialLinks; }
    public function getSpecialties(): array { return $this->specialties; }
    public function getMetadata(): array { return $this->metadata; }
    public function getUserId(): ?int { return $this->userId; }
    public function getBirthDate(): ?\DateTimeImmutable { return $this->birthDate; }
    public function getNationality(): ?string { return $this->nationality; }

    public function setId(int $id): void { $this->id = $id; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setStatus(AuthorStatus $status): void { $this->status = $status; }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name->toArray(),
            'full_name' => $this->getFullName(),
            'display_name' => $this->getDisplayName(),
            'initials' => $this->getInitials(),
            'biography' => $this->biography->toArray(),
            'status' => $this->status->getValue(),
            'status_label' => $this->status->getLabel(),
            'status_color' => $this->status->getColor(),
            'email' => $this->email,
            'phone' => $this->phone,
            'website' => $this->website,
            'avatar' => $this->avatar,
            'social_links' => $this->socialLinks,
            'specialties' => $this->specialties,
            'metadata' => $this->metadata,
            'user_id' => $this->userId,
            'birth_date' => $this->birthDate?->format('Y-m-d'),
            'nationality' => $this->nationality,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
}