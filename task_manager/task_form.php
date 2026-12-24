<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Priority.php';
require_once __DIR__ . '/classes/Status.php';
require_once __DIR__ . '/classes/Goal.php';
require_once __DIR__ . '/classes/Resource.php';
require_once __DIR__ . '/classes/Task.php';
require_once __DIR__ . '/includes/helpers.php';

$db = (new Database())->getConnection();

$categoryModel = new Category($db);
$priorityModel = new Priority($db);
$statusModel   = new Status($db);
$goalModel     = new Goal($db);
$resourceModel = new Resource($db);
$taskModel     = new Task($db);

$categories = $categoryModel->getAll();
$priorities = $priorityModel->getAll();
$statuses   = $statusModel->getAll();
$goals      = $goalModel->getAll();
$resources  = $resourceModel->getAll();

$editId = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
$isEdit = ($editId !== false && $editId !== null && $editId > 0);

$formData = [
    'title'          => '',
    'description'    => '',
    'deadline'       => '',
    'completion_pct' => 0,
    'id_category'    => 1,
    'id_priority'    => 3,
    'id_status'      => 1,
    'is_archived'    => 0,
    'goal_ids'       => [],
    'resource_ids'   => [],
];

if ($isEdit) {
    $existing = $taskModel->findById((int) $editId);
    if (!$existing) {
        setFlash('error', 'Task to edit was not found.');
        header('Location: index.php');
        exit;
    }

    $formData = [
        'title'          => (string) $existing['title'],
        'description'    => (string) ($existing['description'] ?? ''),
        'deadline'       => (string) ($existing['deadline'] ?? ''),
        'completion_pct' => (int) ($existing['completion_pct'] ?? 0),
        'id_category'    => (int) $existing['id_category'],
        'id_priority'    => (int) $existing['id_priority'],
        'id_status'      => (int) $existing['id_status'],
        'is_archived'    => (int) $existing['is_archived'],
        'goal_ids'       => $existing['goal_ids'] ?? [],
        'resource_ids'   => $existing['resource_ids'] ?? [],
    ];
}

$errors = $_SESSION['form_errors'] ?? [];
$savedData = $_SESSION['form_data'] ?? null;
unset($_SESSION['form_errors'], $_SESSION['form_data']);

if (is_array($savedData)) {
    $formData = array_merge($formData, $savedData);
}

$token = csrfToken();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit Task' : 'New Task' ?> — Task Manager</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <h1><?= $isEdit ? 'Edit Task' : 'Create New Task' ?></h1>
        <nav class="nav-links">
            <a href="index.php">Dashboard</a>
            <a href="task_form.php">+ New Task</a>
            <a href="analytics.php">Analytics</a>
        </nav>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="actions/save_task.php" class="task-form">
            <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id_task_" value="<?= (int) $editId ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="title">Title *</label>
                <input
                    id="title"
                    type="text"
                    name="title"
                    maxlength="150"
                    required
                    value="<?= e($formData['title']) ?>"
                >
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3"><?= e($formData['description']) ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="deadline">Deadline (optional)</label>
                    <input id="deadline" type="date" name="deadline" value="<?= e($formData['deadline']) ?>">
                </div>

                <div class="form-group">
                    <label for="completion_pct">Completion % (0–100)</label>
                    <input
                        id="completion_pct"
                        type="number"
                        name="completion_pct"
                        min="0"
                        max="100"
                        value="<?= (int) $formData['completion_pct'] ?>"
                    >
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="id_category">Category</label>
                    <select id="id_category" name="id_category">
                        <?php foreach ($categories as $cat): ?>
                            <option
                                value="<?= (int) $cat['id_category'] ?>"
                                <?= (int) $formData['id_category'] === (int) $cat['id_category'] ? 'selected' : '' ?>
                            >
                                <?= e($cat['categoryname_']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_priority">Priority</label>
                    <select id="id_priority" name="id_priority">
                        <?php foreach ($priorities as $prio): ?>
                            <option
                                value="<?= (int) $prio['id_priority'] ?>"
                                <?= (int) $formData['id_priority'] === (int) $prio['id_priority'] ? 'selected' : '' ?>
                            >
                                <?= e($prio['level']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_status">Status</label>
                    <select id="id_status" name="id_status">
                        <?php foreach ($statuses as $st): ?>
                            <option
                                value="<?= (int) $st['id_status'] ?>"
                                <?= (int) $formData['id_status'] === (int) $st['id_status'] ? 'selected' : '' ?>
                            >
                                <?= e($st['status_label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <fieldset class="form-group">
                    <legend>Linked Goals (GOAL)</legend>
                    <?php foreach ($goals as $g): ?>
                        <label class="checkbox-item">
                            <input
                                type="checkbox"
                                name="goal_ids[]"
                                value="<?= (int) $g['idGoal'] ?>"
                                <?= in_array((int) $g['idGoal'], $formData['goal_ids'], true) ? 'checked' : '' ?>
                            >
                            <?= e($g['GoalName_']) ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="form-group">
                    <legend>Linked Resources (RESOURCES)</legend>
                    <?php foreach ($resources as $r): ?>
                        <label class="checkbox-item">
                            <input
                                type="checkbox"
                                name="resource_ids[]"
                                value="<?= (int) $r['id_resource_'] ?>"
                                <?= in_array((int) $r['id_resource_'], $formData['resource_ids'], true) ? 'checked' : '' ?>
                            >
                            <?= e($r['resourceName']) ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            </div>

            <div class="form-group">
                <label class="checkbox-inline">
                    <input
                        type="checkbox"
                        name="is_archived"
                        value="1"
                        <?= (int) $formData['is_archived'] === 1 ? 'checked' : '' ?>
                    >
                    Mark as archived
                </label>
            </div>

            <div class="form-actions">
                <button type="submit"><?= $isEdit ? 'Save Changes' : 'Create Task' ?></button>
                <a href="index.php" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </main>
</body>
</html>
