<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Task.php';

$db = (new Database())->getConnection();
$taskModel = new Task($db);
$filters = $_SESSION['task_filters'] ?? [];
$rows = $taskModel->getFilteredTasks($filters);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="tasks_export_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($out, [
    'ID',
    'Title',
    'Description',
    'Category',
    'Priority',
    'Status',
    'Completion %',
    'Deadline',
    'Goals',
    'Resources',
]);

foreach ($rows as $row) {
    fputcsv($out, [
        $row['id_task_'],
        $row['title'],
        $row['description'] ?? '',
        $row['categoryname_'],
        $row['priority_level'],
        $row['status_label'],
        $row['completion_pct'],
        $row['deadline'] ?? '',
        $row['goals'],
        $row['resources'],
    ]);
}

fclose($out);
exit;
