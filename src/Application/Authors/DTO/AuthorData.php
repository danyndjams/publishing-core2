<?php
// src/Application/Authors/DTO/AuthorData.php

namespace RaphaPublishing\Application\Authors\DTO;

class AuthorData
{
    public ?string $firstName = null;
    public ?string $lastName = null;
    public ?string $middleName = null;
    public ?string $prefix = null;
    public ?string $suffix = null;
    public ?string $biography = null;
    public ?string $biographyExcerpt = null;
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $website = null;
    public ?string $avatar = null;
    public ?array $socialLinks = null;
    public ?array $specialties = null;
    public ?array $metadata = null;
    public ?string $birthDate = null;
    public ?string $nationality = null;
    public ?string $status = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        
        $dto->firstName = $data['first_name'] ?? null;
        $dto->lastName = $data['last_name'] ?? null;
        $dto->middleName = $data['middle_name'] ?? null;
        $dto->prefix = $data['prefix'] ?? null;
        $dto->suffix = $data['suffix'] ?? null;
        $dto->biography = $data['biography'] ?? null;
        $dto->biographyExcerpt = $data['biography_excerpt'] ?? null;
        $dto->email = $data['email'] ?? null;
        $dto->phone = $data['phone'] ?? null;
        $dto->website = $data['website'] ?? null;
        $dto->avatar = $data['avatar'] ?? null;
        $dto->socialLinks = $data['social_links'] ?? null;
        $dto->specialties = $data['specialties'] ?? null;
        $dto->metadata = $data['metadata'] ?? null;
        $dto->birthDate = $data['birth_date'] ?? null;
        $dto->nationality = $data['nationality'] ?? null;
        $dto->status = $data['status'] ?? null;
        
        return $dto;
    }

    public function validate(): array
    {
        $errors = [];

        if (empty($this->firstName)) {
            $errors['first_name'] = 'Le prénom est obligatoire.';
        }

        if (empty($this->lastName)) {
            $errors['last_name'] = 'Le nom est obligatoire.';
        }

        if (!empty($this->email) && !filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "L'email n'est pas valide.";
        }

        if (!empty($this->website) && !filter_var($this->website, FILTER_VALIDATE_URL)) {
            $errors['website'] = "L'URL du site web n'est pas valide.";
        }

        if (!empty($this->birthDate)) {
            $date = \DateTime::createFromFormat('Y-m-d', $this->birthDate);
            if (!$date || $date->format('Y-m-d') !== $this->birthDate) {
                $errors['birth_date'] = 'La date de naissance n\'est pas valide (format YYYY-MM-DD).';
            }
        }

        return $errors;
    }
}