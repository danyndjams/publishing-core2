<?php
// src/Presentation/Finance/Api/FinanceController.php

namespace RaphaPublishing\Presentation\Finance\Api;

use RaphaPublishing\Application\Finance\UseCases\CalculateRoyalties;
use RaphaPublishing\Application\Finance\UseCases\CreateContract;
use RaphaPublishing\Application\Finance\DTO\ContractData;
use RaphaPublishing\Domain\Finance\Repository\ContractRepositoryInterface;
use RaphaPublishing\Domain\Finance\Repository\RoyaltyRepositoryInterface;
use RaphaPublishing\Presentation\Http\BaseRestController;
use WP_REST_Request;
use WP_REST_Response;

class FinanceController extends BaseRestController
{
    private CalculateRoyalties $calculateRoyalties;
    private CreateContract $createContract;
    private ContractRepositoryInterface $contractRepository;
    private RoyaltyRepositoryInterface $royaltyRepository;

    public function __construct(
        CalculateRoyalties $calculateRoyalties,
        CreateContract $createContract,
        ContractRepositoryInterface $contractRepository,
        RoyaltyRepositoryInterface $royaltyRepository
    ) {
        $this->calculateRoyalties = $calculateRoyalties;
        $this->createContract = $createContract;
        $this->contractRepository = $contractRepository;
        $this->royaltyRepository = $royaltyRepository;
    }

    public function registerRoutes(): void
    {
        // Contrats
        register_rest_route('rapha/v1', '/finance/contracts', [
            'methods' => 'GET',
            'callback' => [$this, 'getContracts'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/finance/contracts', [
            'methods' => 'POST',
            'callback' => [$this, 'createContract'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/finance/contracts/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getContract'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/finance/contracts/(?P<id>\d+)/sign', [
            'methods' => 'POST',
            'callback' => [$this, 'signContract'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        // Redevances
        register_rest_route('rapha/v1', '/finance/royalties', [
            'methods' => 'GET',
            'callback' => [$this, 'getRoyalties'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/finance/royalties/calculate', [
            'methods' => 'POST',
            'callback' => [$this, 'calculateRoyalties'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/finance/royalties/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getRoyalty'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/finance/royalties/(?P<id>\d+)/pay', [
            'methods' => 'POST',
            'callback' => [$this, 'payRoyalty'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        // Statistiques
        register_rest_route('rapha/v1', '/finance/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'getStats'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/finance/report', [
            'methods' => 'GET',
            'callback' => [$this, 'generateReport'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
    }

    public function checkPermission(): bool
    {
        return current_user_can('manage_woocommerce') || current_user_can('edit_posts');
    }

    public function getContracts(WP_REST_Request $request): WP_REST_Response
    {
        $page = (int)$request->get_param('page') ?: 1;
        $perPage = (int)$request->get_param('per_page') ?: 20;
        $status = $request->get_param('status');
        $authorId = $request->get_param('author_id');

        $filters = [];
        if ($status) $filters['status'] = $status;
        if ($authorId) $filters['author_id'] = $authorId;

        $contracts = $this->contractRepository->findAll($page, $perPage);
        $total = $this->contractRepository->count($filters);

        $data = array_map(fn($contract) => $contract->toArray(), $contracts);

        return $this->success([
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage),
            ],
        ]);
    }

    public function getContract(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int)$request->get_param('id');
        $contract = $this->contractRepository->findById($id);

        if (!$contract) {
            return $this->error('Contrat non trouvé', 404);
        }

        return $this->success($contract->toArray());
    }

    public function createContract(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $data = ContractData::fromArray($request->get_params());
            
            $errors = $data->validate();
            if (!empty($errors)) {
                return $this->error('Données invalides', 422, $errors);
            }

            $contract = $this->createContract->execute($data);
            
            return $this->success($contract->toArray(), 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function signContract(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $contract = $this->contractRepository->findById($id);

            if (!$contract) {
                return $this->error('Contrat non trouvé', 404);
            }

            $contract->sign();
            $this->contractRepository->save($contract);

            return $this->success([
                'message' => 'Contrat signé avec succès',
                'contract' => $contract->toArray(),
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function getRoyalties(WP_REST_Request $request): WP_REST_Response
    {
        $page = (int)$request->get_param('page') ?: 1;
        $perPage = (int)$request->get_param('per_page') ?: 20;
        $status = $request->get_param('status');
        $authorId = $request->get_param('author_id');
        $period = $request->get_param('period');

        $royalties = $this->royaltyRepository->findAll($page, $perPage);
        
        // Filtrer si nécessaire
        if ($authorId) {
            $royalties = array_filter($royalties, fn($r) => $r->getAuthorId() === (int)$authorId);
        }

        if ($status) {
            $royalties = array_filter($royalties, fn($r) => $r->getStatus()->getValue() === $status);
        }

        if ($period) {
            $royalties = array_filter($royalties, fn($r) => $r->getPeriod() === $period);
        }

        $data = array_map(fn($royalty) => $royalty->toArray(), $royalties);

        return $this->success([
            'data' => $data,
            'total' => count($data),
        ]);
    }

    public function getRoyalty(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int)$request->get_param('id');
        $royalty = $this->royaltyRepository->findById($id);

        if (!$royalty) {
            return $this->error('Redevance non trouvée', 404);
        }

        return $this->success($royalty->toArray());
    }

    public function calculateRoyalties(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $period = $request->get_param('period');
            $bookId = $request->get_param('book_id') ? (int)$request->get_param('book_id') : null;

            if (!$period) {
                return $this->error('La période est obligatoire.', 422);
            }

            $results = $this->calculateRoyalties->execute($period, $bookId);

            return $this->success([
                'message' => 'Calcul des redevances terminé',
                'results' => $results,
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function payRoyalty(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $royalty = $this->royaltyRepository->findById($id);

            if (!$royalty) {
                return $this->error('Redevance non trouvée', 404);
            }

            // Marquer comme payée
            $amount = $royalty->getAmount();
            $royalty->markAsPaid($amount);
            $this->royaltyRepository->save($royalty);

            return $this->success([
                'message' => 'Redevance payée avec succès',
                'royalty' => $royalty->toArray(),
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function getStats(WP_REST_Request $request): WP_REST_Response
    {
        global $wpdb;

        $totalContracts = $this->contractRepository->count();
        $activeContracts = $this->contractRepository->count(['status' => 'active']);

        $totalRoyalties = $this->royaltyRepository->count();
        $pendingRoyalties = $this->royaltyRepository->count(['status' => 'pending']);

        // Calculer le total des redevances
        $royaltiesTable = $wpdb->prefix . 'rapha_royalties';
        $totalAmount = (float)$wpdb->get_var("SELECT SUM(amount) FROM $royaltiesTable");
        $totalPaid = (float)$wpdb->get_var("SELECT SUM(amount_paid) FROM $royaltiesTable");

        return $this->success([
            'contracts' => [
                'total' => $totalContracts,
                'active' => $activeContracts,
            ],
            'royalties' => [
                'total' => $totalRoyalties,
                'pending' => $pendingRoyalties,
                'total_amount' => $totalAmount,
                'total_paid' => $totalPaid,
                'remaining' => $totalAmount - $totalPaid,
            ],
        ]);
    }

    public function generateReport(WP_REST_Request $request): WP_REST_Response
    {
        $period = $request->get_param('period') ?: date('Y-m');
        $authorId = $request->get_param('author_id') ? (int)$request->get_param('author_id') : null;

        $report = [
            'period' => $period,
            'generated_at' => date('Y-m-d H:i:s'),
            'summary' => [],
            'details' => [],
        ];

        if ($authorId) {
            // Rapport pour un auteur spécifique
            $royalties = $this->royaltyRepository->findByAuthorAndPeriod($authorId, $period);
            $total = array_reduce($royalties, fn($sum, $r) => $sum + $r->getAmount()->getAmount(), 0);
            $paid = array_reduce($royalties, fn($sum, $r) => $sum + $r->getAmountPaid()->getAmount(), 0);

            $report['summary'] = [
                'author_id' => $authorId,
                'total_royalties' => $total,
                'total_paid' => $paid,
                'total_pending' => $total - $paid,
                'count' => count($royalties),
            ];

            $report['details'] = array_map(fn($r) => $r->toArray(), $royalties);
        } else {
            // Rapport global
            $royalties = $this->royaltyRepository->findByPeriod($period);
            $total = array_reduce($royalties, fn($sum, $r) => $sum + $r->getAmount()->getAmount(), 0);
            $paid = array_reduce($royalties, fn($sum, $r) => $sum + $r->getAmountPaid()->getAmount(), 0);

            $report['summary'] = [
                'total_royalties' => $total,
                'total_paid' => $paid,
                'total_pending' => $total - $paid,
                'count' => count($royalties),
                'authors' => count(array_unique(array_map(fn($r) => $r->getAuthorId(), $royalties))),
            ];

            $report['details'] = array_map(fn($r) => $r->toArray(), $royalties);
        }

        return $this->success($report);
    }
}