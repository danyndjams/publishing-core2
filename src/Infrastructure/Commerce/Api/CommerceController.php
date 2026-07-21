<?php
// src/Presentation/Commerce/Api/CommerceController.php

namespace RaphaPublishing\Presentation\Commerce\Api;

use RaphaPublishing\Application\Commerce\UseCases\SyncBookToCommerce;
use RaphaPublishing\Domain\Commerce\Repository\CommerceSyncRepositoryInterface;
use RaphaPublishing\Infrastructure\Commerce\WooCommerce\Services\WooCommerceConnectionChecker;
use RaphaPublishing\Presentation\Http\BaseRestController;
use WP_REST_Request;
use WP_REST_Response;

class CommerceController extends BaseRestController
{
    private SyncBookToCommerce $syncBookToCommerce;
    private CommerceSyncRepositoryInterface $syncRepository;
    private WooCommerceConnectionChecker $connectionChecker;

    public function __construct(
        SyncBookToCommerce $syncBookToCommerce,
        CommerceSyncRepositoryInterface $syncRepository,
        WooCommerceConnectionChecker $connectionChecker
    ) {
        $this->syncBookToCommerce = $syncBookToCommerce;
        $this->syncRepository = $syncRepository;
        $this->connectionChecker = $connectionChecker;
    }

    public function registerRoutes(): void
    {
        register_rest_route('rapha/v1', '/commerce/status', [
            'methods' => 'GET',
            'callback' => [$this, 'getStatus'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/commerce/sync/(?P<book_id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'syncBook'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/commerce/sync/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'getSyncStats'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/commerce/sync/errors', [
            'methods' => 'GET',
            'callback' => [$this, 'getSyncErrors'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
    }

    public function checkPermission(): bool
    {
        return current_user_can('manage_woocommerce') || current_user_can('edit_posts');
    }

    public function getStatus(WP_REST_Request $request): WP_REST_Response
    {
        $available = $this->connectionChecker->isWooCommerceAvailable();
        $active = $this->connectionChecker->isWooCommerceActive();
        $version = $this->connectionChecker->getWooCommerceVersion();

        return $this->success([
            'woocommerce_available' => $available,
            'woocommerce_active' => $active,
            'woocommerce_version' => $version,
            'status' => ($available && $active) ? 'ready' : 'unavailable',
            'message' => ($available && $active) 
                ? 'WooCommerce est prêt à être utilisé.' 
                : 'WooCommerce n\'est pas disponible.',
        ]);
    }

    public function syncBook(WP_REST_Request $request): WP_REST_Response
    {
        $bookId = (int)$request->get_param('book_id');

        if (!$bookId) {
            return $this->error('ID du livre requis.', 400);
        }

        try {
            $result = $this->syncBookToCommerce->execute($bookId);

            if ($result['success']) {
                return $this->success($result);
            } else {
                return $this->error($result['message'], 422);
            }
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    public function getSyncStats(WP_REST_Request $request): WP_REST_Response
    {
        $stats = $this->syncRepository->getSyncStats();

        return $this->success($stats);
    }

    public function getSyncErrors(WP_REST_Request $request): WP_REST_Response
    {
        $errors = $this->syncRepository->getSyncErrors();

        return $this->success($errors);
    }
}