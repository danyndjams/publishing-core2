<?php
// src/Presentation/Http/BaseRestController.php

namespace RaphaPublishing\Presentation\Http;

use WP_REST_Response;

abstract class BaseRestController
{
    protected function success($data = null, int $status = 200): WP_REST_Response
    {
        $response = [
            'success' => true,
            'data' => $data,
        ];

        return new WP_REST_Response($response, $status);
    }

    protected function error(string $message, int $status = 400, $errors = null): WP_REST_Response
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return new WP_REST_Response($response, $status);
    }

    abstract public function registerRoutes(): void;
    abstract public function checkPermission(): bool;
}