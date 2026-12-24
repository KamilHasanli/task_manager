<?php

declare(strict_types=1);

class Goal
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT idGoal, GoalName_ FROM GOAL ORDER BY GoalName_ ASC"
        );
        return $stmt->fetchAll();
    }
}
