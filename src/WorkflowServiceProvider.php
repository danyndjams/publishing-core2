<?php
// src/WorkflowServiceProvider.php

namespace RaphaPublishing;

use RaphaPublishing\Module\ServiceProvider;
use RaphaPublishing\Domain\Workflow\Repository\WorkflowRepositoryInterface;
use RaphaPublishing\Infrastructure\Workflow\Persistence\WordpressWorkflowRepository;
use RaphaPublishing\Application\Workflow\UseCases\StartWorkflow;
use RaphaPublishing\Application\Workflow\UseCases\AdvanceWorkflow;
use RaphaPublishing\Application\Workflow\UseCases\RejectWorkflow;
use RaphaPublishing\Presentation\Workflow\Api\WorkflowController;

class WorkflowServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Enregistrer le repository
        $this->container->bind(
            WorkflowRepositoryInterface::class,
            WordpressWorkflowRepository::class,
            true
        );

        // Enregistrer les cas d'utilisation
        $this->container->bind(StartWorkflow::class, StartWorkflow::class);
        $this->container->bind(AdvanceWorkflow::class, AdvanceWorkflow::class);
        $this->container->bind(RejectWorkflow::class, RejectWorkflow::class);

        // Enregistrer le contrôleur
        $this->container->singleton(WorkflowController::class, function($container) {
            return new WorkflowController(
                $container->get(StartWorkflow::class),
                $container->get(AdvanceWorkflow::class),
                $container->get(RejectWorkflow::class),
                $container->get(WorkflowRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        // Enregistrer les routes API
        add_action('rest_api_init', function() {
            $this->container->get(WorkflowController::class)->registerRoutes();
        });

        // Ajouter le menu
        add_action('admin_menu', function() {
            add_submenu_page(
                'rapha-books',
                'Workflows',
                'Workflows',
                'edit_posts',
                'rapha-workflows',
                [$this, 'renderAdminPage']
            );
        });

        // Ajouter des hooks pour les événements workflow
        $this->registerEventHooks();
    }

    private function registerEventHooks(): void
    {
        // Quand un workflow est complété
        add_action('rapha_workflow_completed', function($workflow) {
            // Mettre à jour le statut du livre associé
            if ($workflow->getEntityType() === 'book') {
                $this->updateBookStatus($workflow);
            }
        });

        // Quand un workflow est rejeté
        add_action('rapha_workflow_rejected', function($workflow, $reason) {
            // Envoyer une notification
            $this->sendRejectionNotification($workflow, $reason);
        });
    }

    private function updateBookStatus($workflow): void
    {
        // Récupérer le livre associé et mettre à jour son statut
        // Implémentation à compléter
    }

    private function sendRejectionNotification($workflow, $reason): void
    {
        // Envoyer une notification par email
        // Implémentation à compléter
    }

    public function renderAdminPage(): void
    {
        echo '<div class="wrap">';
        echo '<h1>Gestion des Workflows</h1>';
        echo '<div id="rapha-workflows-app"></div>';
        echo '</div>';
    }
}