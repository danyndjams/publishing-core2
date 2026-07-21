<?php
// src/Presentation/Authors/Api/AuthorController.php

namespace RaphaPublishing\Presentation\Authors\Api;

use RaphaPublishing\Application\Authors\UseCases\CreateAuthor;
use RaphaPublishing\Application\Authors\UseCases\UpdateAuthor;
use RaphaPublishing\Application\Authors\UseCases\ArchiveAuthor;
use RaphaPublishing\Application\Authors\UseCases\DeleteAuthor;
use RaphaPublishing\Application\Authors\DTO\AuthorData;
use RaphaPublishing\Domain\Authors\Repository\AuthorRepositoryInterface;
use RaphaPublishing\Presentation\Http\BaseRestController;
use WP_REST_Request;
use WP_REST_Response;

class AuthorController extends BaseRestController
{
    private CreateAuthor $createAuthor;
    private UpdateAuthor $updateAuthor;
    private ArchiveAuthor $archiveAuthor;
    private DeleteAuthor $deleteAuthor;
    private AuthorRepositoryInterface $repository;

    public function __construct(
        CreateAuthor $createAuthor,
        UpdateAuthor $updateAuthor,
        ArchiveAuthor $archiveAuthor,
        DeleteAuthor $deleteAuthor,
        AuthorRepositoryInterface $repository
    ) {
        $this->createAuthor = $createAuthor;
        $this->updateAuthor = $updateAuthor;
        $this->archiveAuthor = $archiveAuthor;
        $this->deleteAuthor = $deleteAuthor;
        $this->repository = $repository;
    }

    public function registerRoutes(): void
    {
        register_rest_route('rapha/v1', '/authors', [
            'methods' => 'GET',
            'callback' => [$this, 'getAuthors'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/authors', [
            'methods' => 'POST',
            'callback' => [$this, 'createAuthor'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/authors/search', [
            'methods' => 'GET',
            'callback' => [$this, 'searchAuthors'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/authors/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getAuthor'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/authors/(?P<id>\d+)', [
            'methods' => 'PUT',
            'callback' => [$this, 'updateAuthor'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/authors/(?P<id>\d+)', [
            'methods' => 'DELETE',
            'callback' => [$this, 'deleteAuthor'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/authors/(?P<id>\d+)/archive', [
            'methods' => 'POST',
            'callback' => [$this, 'archiveAuthor'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/authors/(?P<id>\d+)/activate', [
            'methods' => 'POST',
            'callback' => [$this, 'activateAuthor'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
    }

    public function checkPermission(): bool
    {
        return current_user_can('edit_posts');
    }

    public function getAuthors(WP_REST_Request $request): WP_REST_Response
    {
        $page = (int)$request->get_param('page') ?: 1;
        $perPage = (int)$request->get_param('per_page') ?: 20;
        $status = $request->get_param('status');

        $filters = [];
        if ($status) $filters['status'] = $status;

        $authors = $this->repository->findAll($page, $perPage);
        $total = $this->repository->count($filters);

        $data = array_map(function($author) {
            return $author->toArray();
        }, $authors);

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

    public function getAuthor(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int)$request->get_param('id');
        $author = $this->repository->findById($id);

        if (!$author) {
            return $this->error('Auteur non trouvé', 404);
        }

        return $this->success($author->toArray());
    }

    public function searchAuthors(WP_REST_Request $request): WP_REST_Response
    {
        $query = $request->get_param('q') ?: '';
        
        if (empty($query)) {
            return $this->success([]);
        }

        $authors = $this->repository->search($query);
        
        $data = array_map(function($author) {
            return $author->toArray();
        }, $authors);

        return $this->success($data);
    }

    public function createAuthor(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $data = AuthorData::fromArray($request->get_params());
            
            $errors = $data->validate();
            if (!empty($errors)) {
                return $this->error('Données invalides', 422, $errors);
            }

            $author = $this->createAuthor->execute($data);
            
            return $this->success($author->toArray(), 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function updateAuthor(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $data = AuthorData::fromArray($request->get_params());

            $author = $this->updateAuthor->execute($id, $data);
            
            return $this->success($author->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function archiveAuthor(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $this->archiveAuthor->execute($id);
            
            return $this->success(['message' => 'Auteur archivé avec succès']);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function activateAuthor(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $author = $this->repository->findById($id);
            
            if (!$author) {
                throw new \Exception('Auteur non trouvé');
            }

            $author->activate();
            $this->repository->save($author);
            
            return $this->success(['message' => 'Auteur activé avec succès']);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function deleteAuthor(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $this->deleteAuthor->execute($id);
            
            return $this->success(['message' => 'Auteur supprimé avec succès']);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}