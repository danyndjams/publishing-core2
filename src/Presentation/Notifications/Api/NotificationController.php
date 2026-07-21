<?php
// src/Presentation/Notifications/Api/NotificationController.php

namespace RaphaPublishing\Presentation\Notifications\Api;

use RaphaPublishing\Application\Notifications\UseCases\SendNotification;
use RaphaPublishing\Application\Notifications\UseCases\CreateNotificationTemplate;
use RaphaPublishing\Application\Notifications\DTO\NotificationData;
use RaphaPublishing\Application\Notifications\DTO\NotificationTemplateData;
use RaphaPublishing\Domain\Notifications\Repository\NotificationRepositoryInterface;
use RaphaPublishing\Domain\Notifications\Repository\NotificationTemplateRepositoryInterface;
use RaphaPublishing\Presentation\Http\BaseRestController;
use WP_REST_Request;
use WP_REST_Response;

class NotificationController extends BaseRestController
{
    private SendNotification $sendNotification;
    private CreateNotificationTemplate $createTemplate;
    private NotificationRepositoryInterface $notificationRepository;
    private NotificationTemplateRepositoryInterface $templateRepository;

    public function __construct(
        SendNotification $sendNotification,
        CreateNotificationTemplate $createTemplate,
        NotificationRepositoryInterface $notificationRepository,
        NotificationTemplateRepositoryInterface $templateRepository
    ) {
        $this->sendNotification = $sendNotification;
        $this->createTemplate = $createTemplate;
        $this->notificationRepository = $notificationRepository;
        $this->templateRepository = $templateRepository;
    }

    public function registerRoutes(): void
    {
        // Notifications
        register_rest_route('rapha/v1', '/notifications', [
            'methods' => 'GET',
            'callback' => [$this, 'getNotifications'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/notifications', [
            'methods' => 'POST',
            'callback' => [$this, 'sendNotification'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/notifications/unread/count', [
            'methods' => 'GET',
            'callback' => [$this, 'getUnreadCount'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/notifications/(?P<id>\d+)/read', [
            'methods' => 'POST',
            'callback' => [$this, 'markAsRead'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/notifications/read-all', [
            'methods' => 'POST',
            'callback' => [$this, 'markAllAsRead'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        // Templates
        register_rest_route('rapha/v1', '/notifications/templates', [
            'methods' => 'GET',
            'callback' => [$this, 'getTemplates'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/notifications/templates', [
            'methods' => 'POST',
            'callback' => [$this, 'createTemplate'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/notifications/templates/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getTemplate'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
    }

    public function checkPermission(): bool
    {
        return is_user_logged_in();
    }

    public function getNotifications(WP_REST_Request $request): WP_REST_Response
    {
        $userId = get_current_user_id();
        $limit = (int)$request->get_param('limit') ?: 50;
        $status = $request->get_param('status');

        if ($status === 'unread') {
            $notifications = $this->notificationRepository->findUnreadByUser($userId, $limit);
        } else {
            $notifications = $this->notificationRepository->findByUser($userId, $limit);
        }

        $data = array_map(fn($n) => $n->toArray(), $notifications);

        return $this->success([
            'data' => $data,
            'total' => count($data),
            'unread_count' => $this->notificationRepository->countUnread($userId),
        ]);
    }

    public function getUnreadCount(WP_REST_Request $request): WP_REST_Response
    {
        $userId = get_current_user_id();
        $count = $this->notificationRepository->countUnread($userId);

        return $this->success(['unread_count' => $count]);
    }

    public function sendNotification(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $data = NotificationData::fromArray($request->get_params());
            
            $errors = $data->validate();
            if (!empty($errors)) {
                return $this->error('Données invalides', 422, $errors);
            }

            $notification = $this->sendNotification->execute($data);
            
            return $this->success($notification->toArray(), 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function markAsRead(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $notification = $this->notificationRepository->findById($id);

            if (!$notification) {
                return $this->error('Notification non trouvée', 404);
            }

            // Vérifier que l'utilisateur est le destinataire
            if ($notification->getUserId() !== get_current_user_id()) {
                return $this->error('Accès non autorisé', 403);
            }

            $notification->markAsRead();
            $this->notificationRepository->save($notification);

            return $this->success(['message' => 'Notification marquée comme lue']);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function markAllAsRead(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $userId = get_current_user_id();
            $this->notificationRepository->markAllAsRead($userId);

            return $this->success(['message' => 'Toutes les notifications ont été marquées comme lues']);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function getTemplates(WP_REST_Request $request): WP_REST_Response
    {
        $templates = $this->templateRepository->findAll();
        $data = array_map(fn($t) => $t->toArray(), $templates);

        return $this->success($data);
    }

    public function getTemplate(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int)$request->get_param('id');
        $template = $this->templateRepository->findById($id);

        if (!$template) {
            return $this->error('Template non trouvé', 404);
        }

        return $this->success($template->toArray());
    }

    public function createTemplate(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $data = NotificationTemplateData::fromArray($request->get_params());
            
            $errors = $data->validate();
            if (!empty($errors)) {
                return $this->error('Données invalides', 422, $errors);
            }

            $template = $this->createTemplate->execute($data);
            
            return $this->success($template->toArray(), 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}