<?php

declare(strict_types=1);

class Category
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT id_category, categoryname_ FROM CATEGORIES ORDER BY categoryname_ ASC"
        );
        return $stmt->fetchAll();
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM CATEGORIES WHERE id_category = :id");
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }
}
