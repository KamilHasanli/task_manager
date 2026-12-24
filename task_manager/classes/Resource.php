<?php

declare(strict_types=1);

class Resource
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT id_resource_, resourceName, linkUrl_, description
             FROM RESOURCES
             ORDER BY resourceName ASC"
        );
        return $stmt->fetchAll();
    }
}
