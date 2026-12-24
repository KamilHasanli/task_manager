<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Task.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Invalid request CSRF token does not match.');
    header('Location: ../index.php');
    exit;
}

$taskId = filter_input(INPUT_POST, 'id_task_', FILTER_VALIDATE_INT);
if (!$taskId) {
    setFlash('error', 'Task id is wrong');
    header('Location: ../index.php');
    exit;
}

try {
    $db = (new Database())->getConnection();
    $taskModel = new Task($db);
    $taskModel->delete($taskId);
    setFlash('success', 'Task deleted');
} catch (Throwable $e) {
    setFlash('error', 'There is an error while deleting');
}

header('Location: ../index.php');
exit;
