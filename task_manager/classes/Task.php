<?php

declare(strict_types=1);

class Task
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getFilteredTasks(array $filters = []): array
    {
        $sql = "SELECT
                    t.id_task_,
                    t.title,
                    t.description,
                    t.deadline,
                    t.completion_pct,
                    t.is_archived,
                    t.id_category,
                    t.id_priority,
                    t.id_status,
                    c.categoryname_,
                    p.level AS priority_level,
                    s.status_label,
                    COALESCE(GROUP_CONCAT(DISTINCT g.GoalName_ SEPARATOR ', '), '') AS goals,
                    COALESCE(GROUP_CONCAT(DISTINCT r.resourceName SEPARATOR ', '), '') AS resources
                FROM TASKS t
                INNER JOIN CATEGORIES c ON t.id_category = c.id_category
                INNER JOIN PRIORITIES p ON t.id_priority = p.id_priority
                INNER JOIN STATUSES s ON t.id_status = s.id_status
                LEFT JOIN TO_ACHIVE_TO tat ON t.id_task_ = tat.id_task_
                LEFT JOIN GOAL g ON tat.idGoal = g.idGoal
                LEFT JOIN TO_USE_ tu ON t.id_task_ = tu.id_task_
                LEFT JOIN RESOURCES r ON tu.id_resource_ = r.id_resource_";

        $where = [];
        $params = [];

        $archiveMode = (string) ($filters['archive'] ?? ($filters['show_archived'] ?? 'active'));

        if ($archiveMode === 'archived' || $archiveMode === '1' || $archiveMode === 'only_archived') {
            $where[] = "t.is_archived = 1";
        } elseif ($archiveMode === 'all') {
            // Return both active and archived tasks.
        } else {
            $where[] = "t.is_archived = 0";
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = "(t.title LIKE :search_title OR t.description LIKE :search_desc)";
            $params[':search_title'] = '%' . $search . '%';
            $params[':search_desc'] = '%' . $search . '%';
        }

        if (!empty($filters['category_id'])) {
            $where[] = "t.id_category = :category_id";
            $params[':category_id'] = (int) $filters['category_id'];
        }

        if (!empty($filters['priority_id'])) {
            $where[] = "t.id_priority = :priority_id";
            $params[':priority_id'] = (int) $filters['priority_id'];
        }

        if (!empty($filters['status_id'])) {
            $where[] = "t.id_status = :status_id";
            $params[':status_id'] = (int) $filters['status_id'];
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " GROUP BY t.id_task_";

        $sort = (string) ($filters['sort'] ?? 'deadline_asc');
        $orderBy = match ($sort) {
            'deadline_desc' => "t.deadline IS NULL, t.deadline DESC, t.id_task_ DESC",
            'priority_asc'  => "p.id_priority ASC, t.deadline ASC",
            'progress_desc' => "t.completion_pct DESC, t.id_task_ DESC",
            'newest'        => "t.id_task_ DESC",
            default         => "t.deadline IS NULL, t.deadline ASC, t.id_task_ DESC",
        };

        $sql .= " ORDER BY " . $orderBy;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                id_task_,
                title,
                description,
                deadline,
                completion_pct,
                id_category,
                id_priority,
                id_status,
                is_archived
            FROM TASKS
            WHERE id_task_ = :id"
        );
        $stmt->execute([':id' => $id]);
        $task = $stmt->fetch();

        if (!$task) {
            return null;
        }

        $goalStmt = $this->db->prepare("SELECT idGoal FROM TO_ACHIVE_TO WHERE id_task_ = :id");
        $goalStmt->execute([':id' => $id]);
        $task['goal_ids'] = array_map('intval', $goalStmt->fetchAll(PDO::FETCH_COLUMN));

        $resStmt = $this->db->prepare("SELECT id_resource_ FROM TO_USE_ WHERE id_task_ = :id");
        $resStmt->execute([':id' => $id]);
        $task['resource_ids'] = array_map('intval', $resStmt->fetchAll(PDO::FETCH_COLUMN));

        return $task;
    }

    public function create(array $data): int
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO TASKS (
                    title,
                    description,
                    deadline,
                    completion_pct,
                    id_category,
                    id_priority,
                    id_status,
                    is_archived
                ) VALUES (
                    :title,
                    :description,
                    :deadline,
                    :completion_pct,
                    :id_category,
                    :id_priority,
                    :id_status,
                    :is_archived
                )"
            );

            $stmt->execute([
                ':title'          => $data['title'],
                ':description'    => $data['description'] !== '' ? $data['description'] : null,
                ':deadline'       => $data['deadline'] !== '' ? $data['deadline'] : null,
                ':completion_pct' => (int) $data['completion_pct'],
                ':id_category'    => (int) $data['id_category'],
                ':id_priority'    => (int) $data['id_priority'],
                ':id_status'      => (int) $data['id_status'],
                ':is_archived'    => !empty($data['is_archived']) ? 1 : 0,
            ]);

            $taskId = (int) $this->db->lastInsertId();

            $this->syncGoals($taskId, $data['goal_ids'] ?? []);
            $this->syncResources($taskId, $data['resource_ids'] ?? []);

            $this->db->commit();

            return $taskId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "UPDATE TASKS SET
                    title = :title,
                    description = :description,
                    deadline = :deadline,
                    completion_pct = :completion_pct,
                    id_category = :id_category,
                    id_priority = :id_priority,
                    id_status = :id_status,
                    is_archived = :is_archived
                WHERE id_task_ = :id"
            );

            $stmt->execute([
                ':id'             => $id,
                ':title'          => $data['title'],
                ':description'    => $data['description'] !== '' ? $data['description'] : null,
                ':deadline'       => $data['deadline'] !== '' ? $data['deadline'] : null,
                ':completion_pct' => (int) $data['completion_pct'],
                ':id_category'    => (int) $data['id_category'],
                ':id_priority'    => (int) $data['id_priority'],
                ':id_status'      => (int) $data['id_status'],
                ':is_archived'    => !empty($data['is_archived']) ? 1 : 0,
            ]);

            $this->syncGoals($id, $data['goal_ids'] ?? []);
            $this->syncResources($id, $data['resource_ids'] ?? []);

            $this->db->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateStatus(int $id, int $statusId): bool
    {
        $completionPct = match ($statusId) {
            3       => 100,
            2       => 50,
            default => null,
        };

        if ($completionPct !== null) {
            $stmt = $this->db->prepare(
                "UPDATE TASKS SET id_status = :status_id, completion_pct = :pct WHERE id_task_ = :id"
            );
            return $stmt->execute([
                ':status_id' => $statusId,
                ':pct'       => $completionPct,
                ':id'        => $id,
            ]);
        }

        $stmt = $this->db->prepare("UPDATE TASKS SET id_status = :status_id WHERE id_task_ = :id");
        return $stmt->execute([
            ':status_id' => $statusId,
            ':id'        => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM TASKS WHERE id_task_ = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function getStatusCounts(?string $fromDate = null, ?string $toDate = null): array
    {
        $sql = "SELECT
                    s.id_status,
                    s.status_label,
                    COUNT(t.id_task_) AS total
                FROM STATUSES s
                LEFT JOIN TASKS t
                    ON s.id_status = t.id_status
                    AND t.is_archived = 0";

        $params = [];
        if ($fromDate !== null && $toDate !== null) {
            $sql .= " AND t.deadline IS NOT NULL AND t.deadline BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $fromDate;
            $params[':to_date'] = $toDate;
        }

        $sql .= " GROUP BY s.id_status, s.status_label ORDER BY s.id_status ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getPriorityCounts(?string $fromDate = null, ?string $toDate = null): array
    {
        $sql = "SELECT
                    p.id_priority,
                    p.level,
                    COUNT(t.id_task_) AS total
                FROM PRIORITIES p
                LEFT JOIN TASKS t
                    ON p.id_priority = t.id_priority
                    AND t.is_archived = 0";

        $params = [];
        if ($fromDate !== null && $toDate !== null) {
            $sql .= " AND t.deadline IS NOT NULL AND t.deadline BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $fromDate;
            $params[':to_date'] = $toDate;
        }

        $sql .= " GROUP BY p.id_priority, p.level ORDER BY p.id_priority ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getCategoryCounts(?string $fromDate = null, ?string $toDate = null): array
    {
        $sql = "SELECT
                    c.id_category,
                    c.categoryname_,
                    COUNT(t.id_task_) AS total
                FROM CATEGORIES c
                LEFT JOIN TASKS t
                    ON c.id_category = t.id_category
                    AND t.is_archived = 0";

        $params = [];
        if ($fromDate !== null && $toDate !== null) {
            $sql .= " AND t.deadline IS NOT NULL AND t.deadline BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $fromDate;
            $params[':to_date'] = $toDate;
        }

        $sql .= " GROUP BY c.id_category, c.categoryname_ ORDER BY c.categoryname_ ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function syncGoals(int $taskId, array $goalIds): void
    {
        $delStmt = $this->db->prepare("DELETE FROM TO_ACHIVE_TO WHERE id_task_ = :id");
        $delStmt->execute([':id' => $taskId]);

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $goalIds),
            static fn(int $val): bool => $val > 0
        )));

        if (empty($cleanIds)) {
            return;
        }

        $insStmt = $this->db->prepare(
            "INSERT INTO TO_ACHIVE_TO (id_task_, idGoal) VALUES (:task_id, :goal_id)"
        );

        foreach ($cleanIds as $goalId) {
            $insStmt->execute([
                ':task_id' => $taskId,
                ':goal_id' => $goalId,
            ]);
        }
    }

    private function syncResources(int $taskId, array $resourceIds): void
    {
        $delStmt = $this->db->prepare("DELETE FROM TO_USE_ WHERE id_task_ = :id");
        $delStmt->execute([':id' => $taskId]);

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $resourceIds),
            static fn(int $val): bool => $val > 0
        )));

        if (empty($cleanIds)) {
            return;
        }

        $insStmt = $this->db->prepare(
            "INSERT INTO TO_USE_ (id_task_, id_resource_) VALUES (:task_id, :resource_id)"
        );

        foreach ($cleanIds as $resourceId) {
            $insStmt->execute([
                ':task_id'     => $taskId,
                ':resource_id' => $resourceId,
            ]);
        }
    }
}
