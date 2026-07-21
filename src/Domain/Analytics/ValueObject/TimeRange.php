<?php
// src/Domain/Analytics/ValueObject/TimeRange.php

namespace RaphaPublishing\Domain\Analytics\ValueObject;

class TimeRange
{
    public const TODAY = 'today';
    public const YESTERDAY = 'yesterday';
    public const THIS_WEEK = 'this_week';
    public const LAST_WEEK = 'last_week';
    public const THIS_MONTH = 'this_month';
    public const LAST_MONTH = 'last_month';
    public const THIS_QUARTER = 'this_quarter';
    public const LAST_QUARTER = 'last_quarter';
    public const THIS_YEAR = 'this_year';
    public const LAST_YEAR = 'last_year';
    public const LAST_30_DAYS = 'last_30_days';
    public const LAST_90_DAYS = 'last_90_days';
    public const CUSTOM = 'custom';

    private string $value;
    private ?\DateTimeImmutable $startDate;
    private ?\DateTimeImmutable $endDate;

    public function __construct(string $value, ?\DateTimeImmutable $startDate = null, ?\DateTimeImmutable $endDate = null)
    {
        if (!in_array($value, self::getAll())) {
            throw new \InvalidArgumentException("La période '{$value}' n'est pas valide.");
        }

        $this->value = $value;
        $this->startDate = $startDate;
        $this->endDate = $endDate;

        if ($value !== self::CUSTOM) {
            $this->calculateDates();
        }
    }

    private function calculateDates(): void
    {
        $now = new \DateTimeImmutable();
        $today = $now->setTime(0, 0, 0);

        switch ($this->value) {
            case self::TODAY:
                $this->startDate = $today;
                $this->endDate = $now;
                break;
            case self::YESTERDAY:
                $this->startDate = $today->modify('-1 day');
                $this->endDate = $today->modify('-1 second');
                break;
            case self::THIS_WEEK:
                $this->startDate = $today->modify('monday this week');
                $this->endDate = $now;
                break;
            case self::LAST_WEEK:
                $this->startDate = $today->modify('monday last week');
                $this->endDate = $today->modify('sunday last week')->setTime(23, 59, 59);
                break;
            case self::THIS_MONTH:
                $this->startDate = $today->modify('first day of this month');
                $this->endDate = $now;
                break;
            case self::LAST_MONTH:
                $this->startDate = $today->modify('first day of last month');
                $this->endDate = $today->modify('last day of last month')->setTime(23, 59, 59);
                break;
            case self::THIS_QUARTER:
                $month = (int)$today->format('n');
                $quarterMonth = (ceil($month / 3) - 1) * 3 + 1;
                $this->startDate = $today->setDate((int)$today->format('Y'), $quarterMonth, 1);
                $this->endDate = $now;
                break;
            case self::LAST_QUARTER:
                $month = (int)$today->format('n');
                $quarterMonth = (ceil($month / 3) - 2) * 3 + 1;
                $this->startDate = $today->setDate((int)$today->format('Y'), $quarterMonth, 1);
                $this->endDate = $this->startDate->modify('+2 months')->modify('last day of this month')->setTime(23, 59, 59);
                break;
            case self::THIS_YEAR:
                $this->startDate = $today->modify('first day of january this year');
                $this->endDate = $now;
                break;
            case self::LAST_YEAR:
                $this->startDate = $today->modify('first day of january last year');
                $this->endDate = $today->modify('last day of december last year')->setTime(23, 59, 59);
                break;
            case self::LAST_30_DAYS:
                $this->startDate = $today->modify('-30 days');
                $this->endDate = $now;
                break;
            case self::LAST_90_DAYS:
                $this->startDate = $today->modify('-90 days');
                $this->endDate = $now;
                break;
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getLabel(): string
    {
        $labels = [
            self::TODAY => "Aujourd'hui",
            self::YESTERDAY => 'Hier',
            self::THIS_WEEK => 'Cette semaine',
            self::LAST_WEEK => 'La semaine dernière',
            self::THIS_MONTH => 'Ce mois-ci',
            self::LAST_MONTH => 'Le mois dernier',
            self::THIS_QUARTER => 'Ce trimestre',
            self::LAST_QUARTER => 'Le trimestre dernier',
            self::THIS_YEAR => 'Cette année',
            self::LAST_YEAR => "L'année dernière",
            self::LAST_30_DAYS => '30 derniers jours',
            self::LAST_90_DAYS => '90 derniers jours',
            self::CUSTOM => 'Personnalisé',
        ];

        return $labels[$this->value] ?? $this->value;
    }

    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    public function getStartDateFormatted(): ?string
    {
        return $this->startDate?->format('Y-m-d H:i:s');
    }

    public function getEndDateFormatted(): ?string
    {
        return $this->endDate?->format('Y-m-d H:i:s');
    }

    public function getDays(): int
    {
        if (!$this->startDate || !$this->endDate) {
            return 0;
        }

        return (int)$this->startDate->diff($this->endDate)->days + 1;
    }

    public static function getAll(): array
    {
        return [
            self::TODAY,
            self::YESTERDAY,
            self::THIS_WEEK,
            self::LAST_WEEK,
            self::THIS_MONTH,
            self::LAST_MONTH,
            self::THIS_QUARTER,
            self::LAST_QUARTER,
            self::THIS_YEAR,
            self::LAST_YEAR,
            self::LAST_30_DAYS,
            self::LAST_90_DAYS,
            self::CUSTOM,
        ];
    }

    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'label' => $this->getLabel(),
            'start_date' => $this->getStartDateFormatted(),
            'end_date' => $this->getEndDateFormatted(),
            'days' => $this->getDays(),
        ];
    }

    public function __toString(): string
    {
        return $this->value;
    }
}