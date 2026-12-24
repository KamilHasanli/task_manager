<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Task.php';
require_once __DIR__ . '/../classes/Status.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Invalid request CSRF token does not match');
    header('Location: ../index.php');
    exit;
}

$taskId   = filter_input(INPUT_POST, 'id_task_', FILTER_VALIDATE_INT);
$statusId = filter_input(INPUT_POST, 'id_status', FILTER_VALIDATE_INT);

if (!$taskId || !$statusId) {
    setFlash('error', 'The task or status selection is incorrect.');
    header('Location: ../index.php');
    exit;
}

try {
    $db = (new Database())->getConnection();
    $statusModel = new Status($db);

    if (!$statusModel->exists($statusId)) {
        setFlash('error', 'Not found in database.');
        header('Location: ../index.php');
        exit;
    }

    $taskModel = new Task($db);
    $taskModel->updateStatus($taskId, $statusId);
    setFlash('success', 'Status succesfully updated');
} catch (Throwable $e) {
    setFlash('error', 'Error while updating ');
}

header('Location: ../index.php');
exit;
