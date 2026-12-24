<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Category.php';
require_once __DIR__ . '/../classes/Priority.php';
require_once __DIR__ . '/../classes/Status.php';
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

$db = (new Database())->getConnection();
$categoryModel = new Category($db);
$priorityModel = new Priority($db);
$statusModel   = new Status($db);
$taskModel     = new Task($db);

$editId      = isset($_POST['id_task_']) && $_POST['id_task_'] !== ''
    ? filter_var($_POST['id_task_'], FILTER_VALIDATE_INT)
    : null;
$isEdit      = ($editId !== false && $editId !== null && $editId > 0);
$redirectUrl = $isEdit ? '../task_form.php?id=' . (int) $editId : '../task_form.php';

$title       = trim((string) ($_POST['title'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$deadlineRaw = trim((string) ($_POST['deadline'] ?? ''));
$pct         = filter_var($_POST['completion_pct'] ?? 0, FILTER_VALIDATE_INT);
$catId       = filter_var($_POST['id_category'] ?? 0, FILTER_VALIDATE_INT);
$prioId      = filter_var($_POST['id_priority'] ?? 0, FILTER_VALIDATE_INT);
$statusId    = filter_var($_POST['id_status'] ?? 0, FILTER_VALIDATE_INT);
$isArchived  = isset($_POST['is_archived']) ? 1 : 0;
$goalIds     = isset($_POST['goal_ids']) && is_array($_POST['goal_ids'])
    ? array_values(array_unique(array_filter(array_map('intval', $_POST['goal_ids']), fn(int $v): bool => $v > 0)))
    : [];
$resIds      = isset($_POST['resource_ids']) && is_array($_POST['resource_ids'])
    ? array_values(array_unique(array_filter(array_map('intval', $_POST['resource_ids']), fn(int $v): bool => $v > 0)))
    : [];

$deadline = $deadlineRaw;
if ($deadlineRaw !== '' && preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $deadlineRaw, $m)) {
    $deadline = "{$m[3]}-{$m[1]}-{$m[2]}";
}

$formData = [
    'title'          => $title,
    'description'    => $description,
    'deadline'       => $deadline,
    'completion_pct' => $pct !== false ? (int) $pct : 0,
    'id_category'    => $catId !== false ? (int) $catId : 1,
    'id_priority'    => $prioId !== false ? (int) $prioId : 3,
    'id_status'      => $statusId !== false ? (int) $statusId : 1,
    'is_archived'    => $isArchived,
    'goal_ids'       => $goalIds,
    'resource_ids'   => $resIds,
];

$errors = [];

if ($title === '' || mb_strlen($title) > 150) {
    $errors[] = 'It is mandatory and it should not be great than 150 symbols';
}
if ($deadline !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
    $errors[] = 'The format should be like this YYYY-MM-DD .';
}
if ($pct === false || $pct < 0 || $pct > 100) {
    $errors[] = 'Completion percentage should be in between 0-100';
}
if (!$catId || !$categoryModel->exists((int) $catId)) {
    $errors[] = 'Select proper category';
}
if (!$prioId || !$priorityModel->exists((int) $prioId)) {
    $errors[] = 'Selecet proper category';
}
if (!$statusId || !$statusModel->exists((int) $statusId)) {
    $errors[] = 'Select proper category';
}

if (!empty($errors)) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_data']   = $formData;
    header('Location: ' . $redirectUrl);
    exit;
}

try {
    if (method_exists($taskModel, 'update') && (new ReflectionMethod($taskModel, 'update'))->getNumberOfParameters() === 2) {
        if ($isEdit) {
            $taskModel->update((int) $editId, $formData);
            setFlash('success', 'The task updated succesfully');
        } else {
            $taskModel->create($formData);
            setFlash('success', 'New task added succesfully');
        }
    } else {
        $taskModel->title         = $title;
        $taskModel->description   = $description !== '' ? $description : null;
        $taskModel->deadline      = $deadline !== '' ? $deadline : null;
        $taskModel->completionPct = (int) $pct;
        $taskModel->categoryId    = (int) $catId;
        $taskModel->priorityId    = (int) $prioId;
        $taskModel->statusId      = (int) $statusId;
        $taskModel->isArchived    = $isArchived;
        $taskModel->goalIds       = $goalIds;
        $taskModel->resourceIds   = $resIds;

        if ($isEdit) {
            $taskModel->update((int) $editId);
            setFlash('success', 'The task updated succesfully ');
        } else {
            $taskModel->create();
            setFlash('success', 'New task added succesfully');
        }
    }

    header('Location: ../index.php');
    exit;
} catch (Throwable $e) {
    error_log('save_task error: ' . $e->getMessage());
    $_SESSION['form_errors'] = ['We have faced with error during database operation' . $e->getMessage()];
    $_SESSION['form_data']   = $formData;
    header('Location: ' . $redirectUrl);
    exit;
}
