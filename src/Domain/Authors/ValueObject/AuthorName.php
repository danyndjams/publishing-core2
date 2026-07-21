<?php
// src/Domain/Authors/ValueObject/AuthorName.php

namespace RaphaPublishing\Domain\Authors\ValueObject;

class AuthorName
{
    private string $firstName;
    private string $lastName;
    private ?string $middleName = null;
    private ?string $prefix = null;
    private ?string $suffix = null;

    public function __construct(
        string $firstName,
        string $lastName,
        ?string $middleName = null,
        ?string $prefix = null,
        ?string $suffix = null
    ) {
        $this->firstName = trim($firstName);
        $this->lastName = trim($lastName);
        $this->middleName = $middleName ? trim($middleName) : null;
        $this->prefix = $prefix ? trim($prefix) : null;
        $this->suffix = $suffix ? trim($suffix) : null;

        if (empty($this->firstName) || empty($this->lastName)) {
            throw new \InvalidArgumentException("Le prénom et le nom sont obligatoires.");
        }
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getMiddleName(): ?string
    {
        return $this->middleName;
    }

    public function getPrefix(): ?string
    {
        return $this->prefix;
    }

    public function getSuffix(): ?string
    {
        return $this->suffix;
    }

    public function getFullName(): string
    {
        $parts = [];

        if ($this->prefix) {
            $parts[] = $this->prefix;
        }

        $parts[] = $this->firstName;

        if ($this->middleName) {
            $parts[] = $this->middleName;
        }

        $parts[] = $this->lastName;

        if ($this->suffix) {
            $parts[] = $this->suffix;
        }

        return implode(' ', $parts);
    }

    public function getFullNameReversed(): string
    {
        $parts = [];

        $parts[] = $this->lastName;

        if ($this->suffix) {
            $parts[] = $this->suffix;
        }

        $parts[] = $this->firstName;

        if ($this->middleName) {
            $parts[] = $this->middleName;
        }

        return implode(', ', $parts);
    }

    public function getDisplayName(): string
    {
        $parts = [];

        $parts[] = $this->firstName;
        $parts[] = $this->lastName;

        if ($this->suffix) {
            $parts[] = $this->suffix;
        }

        return implode(' ', $parts);
    }

    public function getInitials(): string
    {
        $initials = $this->firstName[0] . $this->lastName[0];
        return strtoupper($initials);
    }

    public function equals(self $name): bool
    {
        return $this->getFullName() === $name->getFullName();
    }

    public function __toString(): string
    {
        return $this->getFullName();
    }

    public function toArray(): array
    {
        return [
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'middle_name' => $this->middleName,
            'prefix' => $this->prefix,
            'suffix' => $this->suffix,
        ];
    }
}