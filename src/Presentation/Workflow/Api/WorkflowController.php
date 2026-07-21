<?php
// src/Presentation/Workflow/Api/WorkflowController.php

namespace RaphaPublishing\Presentation\Workflow\Api;

use RaphaPublishing\Application\Workflow\UseCases\StartWorkflow;
use RaphaPublishing\Application\Workflow\UseCases\AdvanceWorkflow;
use RaphaPublishing\Application\Workflow\UseCases\RejectWorkflow;
use RaphaPublishing\Application\Workflow\DTO\WorkflowData;
use RaphaPublishing\Domain\Workflow\Repository\WorkflowRepositoryInterface;
use RaphaPublishing\Presentation\Http\BaseRestController;
use WP_REST_Request;
use WP_REST_Response;

class WorkflowController extends BaseRestController
{
    private StartWorkflow $startWorkflow;
    private AdvanceWorkflow $advanceWorkflow;
    private RejectWorkflow $rejectWorkflow;
    private WorkflowRepositoryInterface $repository;

    public function __construct(
        StartWorkflow $startWorkflow,
        AdvanceWorkflow $advanceWorkflow,
        RejectWorkflow $rejectWorkflow,
        WorkflowRepositoryInterface $repository
    ) {
        $this->startWorkflow = $startWorkflow;
        $this->advanceWorkflow = $advanceWorkflow;
        $this->rejectWorkflow = $rejectWorkflow;
        $this->repository = $repository;
    }

    public function registerRoutes(): void
    {
        register_rest_route('rapha/v1', '/workflows', [
            'methods' => 'GET',
            'callback' => [$this, 'getWorkflows'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/workflows', [
            'methods' => 'POST',
            'callback' => [$this, 'startWorkflow'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/workflows/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getWorkflow'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/workflows/(?P<id>\d+)/advance', [
            'methods' => 'POST',
            'callback' => [$this, 'advanceWorkflow'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/workflows/(?P<id>\d+)/reject', [
            'methods' => 'POST',
            'callback' => [$this, 'rejectWorkflow'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);

        register_rest_route('rapha/v1', '/workflows/(?P<id>\d+)/status', [
            'methods' => 'GET',
            'callback' => [$this, 'getWorkflowStatus'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
    }

    public function checkPermission(): bool
    {
        return current_user_can('edit_posts');
    }

    public function getWorkflows(WP_REST_Request $request): WP_REST_Response
    {
        $page = (int)$request->get_param('page') ?: 1;
        $perPage = (int)$request->get_param('per_page') ?: 20;
        $status = $request->get_param('status');
        $type = $request->get_param('type');
        $assignee = $request->get_param('assignee');

        $filters = [];
        if ($status) $filters['status'] = $status;
        if ($type) $filters['type'] = $type;
        if ($assignee) $filters['assignee'] = $assignee;

        $workflows = $this->repository->findAll($page, $perPage);
        $total = $this->repository->count($filters);

        $data = array_map(fn($workflow) => $workflow->toArray(), $workflows);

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

    public function getWorkflow(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int)$request->get_param('id');
        $workflow = $this->repository->findById($id);

        if (!$workflow) {
            return $this->error('Workflow non trouvé', 404);
        }

        return $this->success($workflow->toArray());
    }

    public function getWorkflowStatus(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int)$request->get_param('id');
        $workflow = $this->repository->findById($id);

        if (!$workflow) {
            return $this->error('Workflow non trouvé', 404);
        }

        return $this->success([
            'status' => $workflow->getStatus()->getValue(),
            'status_label' => $workflow->getStatus()->getLabel(),
            'status_color' => $workflow->getStatus()->getColor(),
            'progress' => $workflow->getProgress(),
            'current_stage' => $workflow->getCurrentStage()?->toArray(),
            'is_overdue' => $workflow->isOverdue(),
        ]);
    }

    public function startWorkflow(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $data = WorkflowData::fromArray($request->get_params());
            
            $errors = $data->validate();
            if (!empty($errors)) {
                return $this->error('Données invalides', 422, $errors);
            }

            $workflow = $this->startWorkflow->execute($data);
            
            return $this->success($workflow->toArray(), 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function advanceWorkflow(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $workflow = $this->advanceWorkflow->execute($id);
            
            return $this->success([
                'message' => 'Workflow avancé avec succès',
                'workflow' => $workflow->toArray(),
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function rejectWorkflow(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $id = (int)$request->get_param('id');
            $reason = $request->get_param('reason') ?: '';
            
            $workflow = $this->rejectWorkflow->execute($id, $reason);
            
            return $this->success([
                'message' => 'Workflow rejeté avec succès',
                'workflow' => $workflow->toArray(),
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}