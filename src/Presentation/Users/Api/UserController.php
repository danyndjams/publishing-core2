<?php
// src/Presentation/Users/Api/UserController.php

namespace RaphaPublishing\Presentation\Users\Api;

use RaphaPublishing\Application\Users\UseCases\CreateUser;
use RaphaPublishing\Application\Users\UseCases\AssignRole;
use RaphaPublishing\Application\Users\UseCases\CheckPermission;
use RaphaPublishing\Application\Users\DTO\UserData;
use RaphaPublishing\Domain\Users\Repository\UserRepositoryInterface;
use RaphaPublishing\Presentation\Http\BaseRestController;
use WP_REST_Request;
use WP_REST_Response;

class UserController extends BaseRestController
{
    private CreateUser $createUser;
    private AssignRole $assignRole;
    private CheckPermission $checkPermission;
    private UserRepositoryInterface $repository;

    public function __construct(
        CreateUser $createUser,
        AssignRole $assignRole,
        CheckPermission $checkPermission,
        UserRepositoryInterface $repository
    ) {
        $this->createUser = $createUser;
        $this->assignRole = $assignRole;
        $this->checkPermission = $checkPermission;
        $this->repository = $repository;
    }

    public function registerRoutes(): void
    {
        register_rest_route('rapha/v1', '/users', [
            'methods' => 'GET',
            'callback' => [$this, 'getUsers'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/users', [
            'methods' => 'POST',
            'callback' => [$this, 'createUser'],
            'permission_callback' => [$this, 'checkAdminPermission'],
        ]);

        register_rest_route('rapha/v1', '/users/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getUser'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/users/(?P<id>\d+)/roles', [
            'methods' => 'POST',
            'callback' => [$this, 'assignRole'],
            'permission_callback' => [$this, 'checkAdminPermission'],
        ]);

        register_rest_route('rapha/v1', '/users/me', [
            'methods' => 'GET',
            'callback' => [$this, 'getCurrentUser'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/users/check-permission', [
            'methods' => 'POST',
            'callback' => [$this, 'checkUserPermission'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
    }

    public function checkPermission(): bool
    {
        return is_user_logged_in();
    }

    public function checkAdminPermission(): bool
    {
        return current_user_can('manage_options');
    }

    public function getUsers(WP_REST_Request $request): WP_REST_Response
    {
        $page = (int)$request->get_param('page') ?: 1;
        $perPage = (int)$request->get_param('per_page') ?: 20;
        $type = $request->get_param('type');
        $status = $request->get_param('status');

        $filters = [];
        if ($type) $filters['type'] = $type;
        if ($status) $filters['status'] = $status;

        $users = $this->repository->findAll($page, $perPage);
        $total = $this->repository->count($filters);

        $data = array_map(fn($user) => $user->toArray(), $users);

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

    public function getUser(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int)$request->get_param('id');
        $user = $this->repository->findById($id);

        if (!$user) {
            return $this->error('Utilisateur non trouvé', 404);
        }

        return $this->success($user->toArray());
    }

    public function getCurrentUser(WP_REST_Request $request): WP_REST_Response
    {
        $wpUserId = get_current_user_id();
        if (!$wpUserId) {
            return $this->error('Non authentifié', 401);
        }

        $user = $this->repository->findByWpUserId($wpUserId);
        if (!$user) {
            return $this->error('Utilisateur non trouvé', 404);
        }

        return $this->success($user->toArray());
    }

    public function createUser(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $data = UserData::fromArray($request->get_params());
            
            $errors = $data->validate();
            if (!empty($errors)) {
                return $this->error('Données invalides', 422, $errors);
            }

            $user = $this->createUser->execute($data);
            
            return $this->success($user->toArray(), 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function assignRole(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $roleSlug = $request->get_param('role_slug');

            if (empty($roleSlug)) {
                return $this->error('Le rôle est obligatoire.', 422);
            }

            $this->assignRole->execute($id, $roleSlug);

            return $this->success(['message' => 'Rôle assigné avec succès']);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function checkUserPermission(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $userId = (int)$request->get_param('user_id');
            $permission = $request->get_param('permission');

            if (empty($permission)) {
                return $this->error('La permission est obligatoire.', 422);
            }

            $hasPermission = $this->checkPermission->execute($userId, $permission);

            return $this->success([
                'user_id' => $userId,
                'permission' => $permission,
                'has_permission' => $hasPermission,
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}