<?php
// src/Application/Analytics/UseCases/GenerateReport.php

namespace RaphaPublishing\Application\Analytics\UseCases;

use RaphaPublishing\Domain\Analytics\Entity\Report;
use RaphaPublishing\Domain\Analytics\ValueObject\TimeRange;
use RaphaPublishing\Domain\Analytics\Repository\ReportRepositoryInterface;
use RaphaPublishing\Infrastructure\Analytics\Collectors\BookCollector;
use RaphaPublishing\Infrastructure\Analytics\Collectors\AuthorCollector;
use RaphaPublishing\Infrastructure\Analytics\Collectors\SalesCollector;
use RaphaPublishing\Infrastructure\Analytics\Collectors\WorkflowCollector;
use RaphaPublishing\Infrastructure\Analytics\Collectors\FinanceCollector;
use RaphaPublishing\Application\Analytics\DTO\ReportData;
use RaphaPublishing\Shared\Events\EventDispatcher;
use RaphaPublishing\Shared\Logger\LoggerInterface;

class GenerateReport
{
    private ReportRepositoryInterface $repository;
    private BookCollector $bookCollector;
    private AuthorCollector $authorCollector;
    private SalesCollector $salesCollector;
    private WorkflowCollector $workflowCollector;
    private FinanceCollector $financeCollector;
    private EventDispatcher $eventDispatcher;
    private LoggerInterface $logger;

    public function __construct(
        ReportRepositoryInterface $repository,
        BookCollector $bookCollector,
        AuthorCollector $authorCollector,
        SalesCollector $salesCollector,
        WorkflowCollector $workflowCollector,
        FinanceCollector $financeCollector,
        EventDispatcher $eventDispatcher,
        LoggerInterface $logger
    ) {
        $this->repository = $repository;
        $this->bookCollector = $bookCollector;
        $this->authorCollector = $authorCollector;
        $this->salesCollector = $salesCollector;
        $this->workflowCollector = $workflowCollector;
        $this->financeCollector = $financeCollector;
        $this->eventDispatcher = $eventDispatcher;
        $this->logger = $logger;
    }

    public function execute(ReportData $data): Report
    {
        $timeRange = new TimeRange(
            $data->timeRange,
            $data->startDate ? new \DateTimeImmutable($data->startDate) : null,
            $data->endDate ? new \DateTimeImmutable($data->endDate) : null
        );

        $report = new Report(
            $data->name,
            $timeRange,
            $data->metrics ?? []
        );

        $report->setDescription($data->description ?? '');
        $report->setFilters($data->filters ?? []);
        $report->setFormat($data->format ?? 'json');
        $report->setGeneratedBy(get_current_user_id() ?: 0);

        if (!empty($data->metadata)) {
            $report->setMetadata($data->metadata);
        }

        // Collecter les données
        $reportData = $this->collectData($data->metrics ?? [], $timeRange);
        $report->generate($reportData);

        // Sauvegarder
        $savedReport = $this->repository->save($report);

        // Dispatcher les événements
        foreach ($savedReport->getEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }

        $this->logger->info('Rapport généré', [
            'report_id' => $savedReport->getId(),
            'name' => $savedReport->getName(),
        ]);

        return $savedReport;
    }

    private function collectData(array $metrics, TimeRange $timeRange): array
    {
        $data = [];

        // Collecter les données par catégorie
        if (empty($metrics)) {
            // Tout collecter
            $data['books'] = $this->bookCollector->collect($timeRange);
            $data['authors'] = $this->authorCollector->collect($timeRange);
            $data['sales'] = $this->salesCollector->collect($timeRange);
            $data['workflows'] = $this->workflowCollector->collect($timeRange);
            $data['finance'] = $this->financeCollector->collect($timeRange);
        } else {
            // Collecter uniquement les métriques demandées
            foreach ($metrics as $metric) {
                $category = $metric['category'] ?? 'books';
                switch ($category) {
                    case 'books':
                        if (!isset($data['books'])) {
                            $data['books'] = $this->bookCollector->collect($timeRange);
                        }
                        break;
                    case 'authors':
                        if (!isset($data['authors'])) {
                            $data['authors'] = $this->authorCollector->collect($timeRange);
                        }
                        break;
                    case 'sales':
                        if (!isset($data['sales'])) {
                            $data['sales'] = $this->salesCollector->collect($timeRange);
                        }
                        break;
                    case 'workflows':
                        if (!isset($data['workflows'])) {
                            $data['workflows'] = $this->workflowCollector->collect($timeRange);
                        }
                        break;
                    case 'finance':
                        if (!isset($data['finance'])) {
                            $data['finance'] = $this->financeCollector->collect($timeRange);
                        }
                        break;
                }
            }
        }

        return $data;
    }
}