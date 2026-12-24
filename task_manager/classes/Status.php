<?php

declare(strict_types=1);

class Status
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT id_status, status_label FROM STATUSES ORDER BY id_status ASC"
        );
        return $stmt->fetchAll();
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM STATUSES WHERE id_status = :id");
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }
}
