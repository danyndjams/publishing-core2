<?php
// src/Presentation/Books/Api/BookController.php

namespace RaphaPublishing\Presentation\Books\Api;

use RaphaPublishing\Application\Books\UseCases\CreateBook;
use RaphaPublishing\Application\Books\UseCases\UpdateBook;
use RaphaPublishing\Application\Books\UseCases\PublishBook;
use RaphaPublishing\Application\Books\UseCases\DeleteBook;
use RaphaPublishing\Application\Books\DTO\BookData;
use RaphaPublishing\Domain\Books\Repository\BookRepositoryInterface;
use RaphaPublishing\Presentation\Http\BaseRestController;
use RaphaPublishing\Shared\Exceptions\ValidationException;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

class BookController extends BaseRestController
{
    private CreateBook $createBook;
    private UpdateBook $updateBook;
    private PublishBook $publishBook;
    private DeleteBook $deleteBook;
    private BookRepositoryInterface $repository;

    public function __construct(
        CreateBook $createBook,
        UpdateBook $updateBook,
        PublishBook $publishBook,
        DeleteBook $deleteBook,
        BookRepositoryInterface $repository
    ) {
        $this->createBook = $createBook;
        $this->updateBook = $updateBook;
        $this->publishBook = $publishBook;
        $this->deleteBook = $deleteBook;
        $this->repository = $repository;
    }

    public function registerRoutes(): void
    {
        register_rest_route('rapha/v1', '/books', [
            'methods' => 'GET',
            'callback' => [$this, 'getBooks'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/books', [
            'methods' => 'POST',
            'callback' => [$this, 'createBook'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/books/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getBook'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/books/(?P<id>\d+)', [
            'methods' => 'PUT',
            'callback' => [$this, 'updateBook'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/books/(?P<id>\d+)', [
            'methods' => 'DELETE',
            'callback' => [$this, 'deleteBook'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/books/(?P<id>\d+)/publish', [
            'methods' => 'POST',
            'callback' => [$this, 'publishBook'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
    }

    public function checkPermission(): bool
    {
        return current_user_can('edit_posts');
    }

    public function getBooks(WP_REST_Request $request): WP_REST_Response
    {
        $page = (int)$request->get_param('page') ?: 1;
        $perPage = (int)$request->get_param('per_page') ?: 20;
        $status = $request->get_param('status');
        $authorId = $request->get_param('author_id');

        $filters = [];
        if ($status) $filters['status'] = $status;
        if ($authorId) $filters['author_id'] = $authorId;

        $books = $this->repository->findAll($page, $perPage);
        $total = $this->repository->count($filters);

        $data = array_map(function($book) {
            return $book->toArray();
        }, $books);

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

    public function getBook(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int)$request->get_param('id');
        $book = $this->repository->findById($id);

        if (!$book) {
            return $this->error('Livre non trouvé', 404);
        }

        return $this->success($book->toArray());
    }

    public function createBook(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $data = BookData::fromArray($request->get_params());
            
            $errors = $data->validate();
            if (!empty($errors)) {
                return $this->error('Données invalides', 422, $errors);
            }

            $book = $this->createBook->execute($data);
            
            return $this->success($book->toArray(), 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function updateBook(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $data = BookData::fromArray($request->get_params());

            $book = $this->updateBook->execute($id, $data);
            
            return $this->success($book->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function publishBook(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $this->publishBook->execute($id);
            
            return $this->success(['message' => 'Livre publié avec succès']);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function deleteBook(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $this->deleteBook->execute($id);
            
            return $this->success(['message' => 'Livre supprimé avec succès']);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}