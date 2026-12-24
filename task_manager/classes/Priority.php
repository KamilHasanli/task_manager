<?php

declare(strict_types=1);

class Priority
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT id_priority, level FROM PRIORITIES ORDER BY id_priority ASC"
        );
        return $stmt->fetchAll();
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM PRIORITIES WHERE id_priority = :id");
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }
}
