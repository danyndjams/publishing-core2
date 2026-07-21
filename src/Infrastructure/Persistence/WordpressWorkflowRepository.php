<?php
// src/Infrastructure/Workflow/Persistence/WordpressWorkflowRepository.php

namespace RaphaPublishing\Infrastructure\Workflow\Persistence;

use RaphaPublishing\Domain\Workflow\Entity\Workflow;
use RaphaPublishing\Domain\Workflow\Entity\WorkflowStage;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowStatus;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowType;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowPriority;
use RaphaPublishing\Domain\Workflow\ValueObject\WorkflowDeadline;
use RaphaPublishing\Domain\Workflow\Repository\WorkflowRepositoryInterface;
use RaphaPublishing\Infrastructure\WordPress\BaseWordPressRepository;

class WordpressWorkflowRepository extends BaseWordPressRepository implements WorkflowRepositoryInterface
{
    protected string $tableName = 'rapha_workflows';
    protected string $entityClass = Workflow::class;

    public function save(Workflow $workflow): Workflow
    {
        global $wpdb;

        $data = [
            'name' => $workflow->getName(),
            'description' => $workflow->getDescription(),
            'type' => $workflow->getType()->getValue(),
            'status' => $workflow->getStatus()->getValue(),
            'priority' => $workflow->getPriority()->getValue(),
            'entity_id' => $workflow->getEntityId(),
            'entity_type' => $workflow->getEntityType(),
            'created_by' => $workflow->getCreatedBy(),
            'assigned_to' => $workflow->getAssignedTo(),
            'current_stage_index' => $workflow->getCurrentStageIndex(),
            'stages' => json_encode(array_map(fn($stage) => $stage->toArray(), $workflow->getStages())),
            'metadata' => json_encode($workflow->getMetadata()),
            'start_date' => $workflow->getDeadline()->getStartDate()?->format('Y-m-d H:i:s'),
            'due_date' => $workflow->getDeadline()->getDueDate()?->format('Y-m-d H:i:s'),
            'estimated_hours' => $workflow->getDeadline()->getEstimatedHours(),
            'started_at' => $workflow->getStartedAt()?->format('Y-m-d H:i:s'),
            'completed_at' => $workflow->getCompletedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => current_time('mysql'),
        ];

        $table = $wpdb->prefix . $this->tableName;

        if ($workflow->getId()) {
            $wpdb->update($table, $data, ['id' => $workflow->getId()]);
            $id = $workflow->getId();
        } else {
            $data['created_at'] = current_time('mysql');
            $wpdb->insert($table, $data);
            $id = $wpdb->insert_id;
            $workflow->setId($id);
        }

        return $this->findById($id);
    }

    public function findById(int $id): ?Workflow
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id),
            ARRAY_A
        );

        if (!$result) {
            return null;
        }

        return $this->hydrate($result);
    }

    public function findByEntity(int $entityId, string $entityType): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE entity_id = %d AND entity_type = %s ORDER BY created_at DESC",
                $entityId,
                $entityType
            ),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findByStatus(string $status): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE status = %s ORDER BY created_at DESC", $status),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findByType(string $type): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE type = %s ORDER BY created_at DESC", $type),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findByAssignee(int $userId): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE assigned_to = %d AND status NOT IN ('completed', 'rejected', 'cancelled') ORDER BY priority DESC, created_at ASC",
                $userId
            ),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findOverdue(): array
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $now = current_time('mysql');
        
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE due_date < %s AND status NOT IN ('completed', 'rejected', 'cancelled') ORDER BY due_date ASC",
                $now
            ),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function findAll(int $page = 1, int $perPage = 20): array
    {
        global $wpdb;

        $offset = ($page - 1) * $perPage;
        $table = $wpdb->prefix . $this->tableName;

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table ORDER BY created_at DESC LIMIT %d OFFSET %d",
                $perPage,
                $offset
            ),
            ARRAY_A
        );

        return $this->hydrateMultiple($results);
    }

    public function delete(int $id): bool
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        return $wpdb->delete($table, ['id' => $id]) !== false;
    }

    public function count(array $filters = []): int
    {
        global $wpdb;

        $table = $wpdb->prefix . $this->tableName;
        $where = '1=1';

        if (!empty($filters['status'])) {
            $where .= $wpdb->prepare(" AND status = %s", $filters['status']);
        }

        if (!empty($filters['type'])) {
            $where .= $wpdb->prepare(" AND type = %s", $filters['type']);
        }

        if (!empty($filters['assignee'])) {
            $where .= $wpdb->prepare(" AND assigned_to = %d", $filters['assignee']);
        }

        if (!empty($filters['entity_type'])) {
            $where .= $wpdb->prepare(" AND entity_type = %s", $filters['entity_type']);
        }

        return (int)$wpdb->get_var("SELECT COUNT(*) FROM $table WHERE $where");
    }

    protected function hydrate(array $data): Workflow
    {
        $workflow = new Workflow(
            $data['name'],
            new WorkflowType($data['type']),
            new WorkflowPriority($data['priority'])
        );
        
        $workflow->setId((int)$data['id']);
        
        $reflection = new \ReflectionClass($workflow);
        
        foreach ($data as $key => $value) {
            $property = $this->camelize($key);
            
            if ($property === 'id' || $property === 'name' || $property === 'type' || $property === 'priority') {
                continue;
            }

            if ($reflection->hasProperty($property)) {
                $prop = $reflection->getProperty($property);
                $prop->setAccessible(true);
                
                switch ($property) {
                    case 'status':
                        $value = new WorkflowStatus($value);
                        break;
                    case 'stages':
                        $stagesData = $value ? json_decode($value, true) : [];
                        $stages = [];
                        foreach ($stagesData as $stageData) {
                            $stage = new WorkflowStage(
                                $stageData['name'],
                                new WorkflowStatus($stageData['required_status']),
                                $stageData['roles'] ?? []
                            );
                            $stage->setDescription($stageData['description'] ?? '');
                            $stage->setActions($stageData['actions'] ?? []);
                            $stage->setOrder($stageData['order'] ?? null);
                            $stage->setMetadata($stageData['metadata'] ?? []);
                            $stages[] = $stage;
                        }
                        $value = $stages;
                        break;
                    case 'metadata':
                        $value = $value ? json_decode($value, true) : [];
                        break;
                    case 'deadline':
                        $value = new WorkflowDeadline(
                            $data['start_date'] ? new \DateTimeImmutable($data['start_date']) : null,
                            $data['due_date'] ? new \DateTimeImmutable($data['due_date']) : null,
                            (int)$data['estimated_hours']
                        );
                        break;
                    case 'startedAt':
                    case 'completedAt':
                    case 'createdAt':
                    case 'updatedAt':
                        $value = $value ? new \DateTimeImmutable($value) : null;
                        break;
                }
                
                $prop->setValue($workflow, $value);
            }
        }

        $workflow->clearEvents();

        return $workflow;
    }

    protected function hydrateMultiple(array $data): array
    {
        $workflows = [];
        foreach ($data as $row) {
            $workflows[] = $this->hydrate($row);
        }
        return $workflows;
    }

    protected function camelize(string $string): string
    {
        $parts = explode('_', $string);
        $result = array_shift($parts);
        
        foreach ($parts as $part) {
            $result .= ucfirst($part);
        }
        
        return $result;
    }
}