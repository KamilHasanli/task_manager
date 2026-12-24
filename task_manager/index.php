<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Priority.php';
require_once __DIR__ . '/classes/Status.php';
require_once __DIR__ . '/classes/Task.php';
require_once __DIR__ . '/includes/helpers.php';

$db = (new Database())->getConnection();

$categoryModel = new Category($db);
$priorityModel = new Priority($db);
$statusModel   = new Status($db);
$taskModel     = new Task($db);

if (isset($_GET['reset'])) {
    unset($_SESSION['task_filters']);
    header('Location: index.php');
    exit;
}

$defaultFilters = [
    'category_id'   => '',
    'priority_id'   => '',
    'status_id'     => '',
    'search'        => '',
    'sort'          => 'deadline_asc',
    'show_archived' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET)) {
    $filters = [
        'category_id'   => isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int) $_GET['category_id'] : '',
        'priority_id'   => isset($_GET['priority_id']) && $_GET['priority_id'] !== '' ? (int) $_GET['priority_id'] : '',
        'status_id'     => isset($_GET['status_id']) && $_GET['status_id'] !== '' ? (int) $_GET['status_id'] : '',
        'search'        => trim((string) ($_GET['search'] ?? '')),
        'sort'          => (string) ($_GET['sort'] ?? 'deadline_asc'),
        'show_archived' => isset($_GET['show_archived']) && (string) $_GET['show_archived'] === '1' ? 1 : 0,
    ];
    $_SESSION['task_filters'] = $filters;
} else {
    $filters = array_merge($defaultFilters, $_SESSION['task_filters'] ?? []);
}

$categories   = $categoryModel->getAll();
$priorities   = $priorityModel->getAll();
$statuses     = $statusModel->getAll();
$statusCounts = $taskModel->getStatusCounts();
$tasks        = $taskModel->getFilteredTasks($filters);
$flash        = getFlash();
$token        = csrfToken();
$today        = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Manager — Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <h1>Task Manager</h1>
        <nav class="nav-links">
            <a href="index.php">Dashboard</a>
            <a href="task_form.php">+ New Task</a>
            <a href="analytics.php">Analytics</a>
            <a href="actions/export_csv.php">Export CSV</a>
        </nav>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <section class="stats-grid">
            <?php foreach ($statusCounts as $sc): ?>
                <div class="stat-card">
                    <span><?= e($sc['status_label']) ?></span>
                    <strong><?= (int) $sc['total'] ?></strong>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="filter-panel">
            <form method="GET" action="index.php" class="filter-form">
                <input
                    type="text"
                    name="search"
                    placeholder="Search by title or description..."
                    value="<?= e((string) $filters['search']) ?>"
                >

                <select name="category_id">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option
                            value="<?= (int) $cat['id_category'] ?>"
                            <?= (string) $filters['category_id'] === (string) $cat['id_category'] ? 'selected' : '' ?>
                        >
                            <?= e($cat['categoryname_']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="priority_id">
                    <option value="">All Priorities</option>
                    <?php foreach ($priorities as $prio): ?>
                        <option
                            value="<?= (int) $prio['id_priority'] ?>"
                            <?= (string) $filters['priority_id'] === (string) $prio['id_priority'] ? 'selected' : '' ?>
                        >
                            <?= e($prio['level']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="status_id">
                    <option value="">All Statuses</option>
                    <?php foreach ($statuses as $st): ?>
                        <option
                            value="<?= (int) $st['id_status'] ?>"
                            <?= (string) $filters['status_id'] === (string) $st['id_status'] ? 'selected' : '' ?>
                        >
                            <?= e($st['status_label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="sort">
                    <option value="deadline_asc" <?= $filters['sort'] === 'deadline_asc' ? 'selected' : '' ?>>Deadline (Earliest first)</option>
                    <option value="deadline_desc" <?= $filters['sort'] === 'deadline_desc' ? 'selected' : '' ?>>Deadline (Latest first)</option>
                    <option value="priority_asc" <?= $filters['sort'] === 'priority_asc' ? 'selected' : '' ?>>Priority (Urgent to Low)</option>
                    <option value="progress_desc" <?= $filters['sort'] === 'progress_desc' ? 'selected' : '' ?>>Completion % (High to Low)</option>
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option>
                </select>

                <label class="checkbox-inline">
                    <input
                        type="checkbox"
                        name="show_archived"
                        value="1"
                        <?= (int) $filters['show_archived'] === 1 ? 'checked' : '' ?>
                    >
                    Archived
                </label>

                <button type="submit">Filter</button>
                <a href="index.php?reset=1" class="btn-secondary">Reset</a>
            </form>
        </section>

        <section class="table-wrapper">
            <table class="task-table">
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Deadline</th>
                        <th>Progress</th>
                        <th>Goals</th>
                        <th>Resources</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tasks)): ?>
                        <tr>
                            <td colspan="9">No tasks match the selected filters.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $row): ?>
                            <?php
                            $isOverdue = !empty($row['deadline'])
                                && $row['deadline'] < $today
                                && (int) $row['id_status'] !== 3
                                && (int) $row['id_status'] !== 4;
                            ?>
                            <tr class="<?= $isOverdue ? 'row-overdue' : '' ?>">
                                <td>
                                    <strong><?= e($row['title']) ?></strong>
                                    <?php if (!empty($row['description'])): ?>
                                        <div class="task-desc"><?= e($row['description']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($row['categoryname_']) ?></td>
                                <td><?= e($row['priority_level']) ?></td>
                                <td>
                                    <?= !empty($row['deadline']) ? e($row['deadline']) : 'N/A' ?>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge-danger">Overdue</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int) $row['completion_pct'] ?>%</td>
                                <td><?= $row['goals'] !== '' ? e($row['goals']) : 'None' ?></td>
                                <td><?= $row['resources'] !== '' ? e($row['resources']) : 'None' ?></td>
                                <td>
                                    <form method="POST" action="actions/update_status.php" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                                        <input type="hidden" name="id_task_" value="<?= (int) $row['id_task_'] ?>">
                                        <select name="id_status" onchange="this.form.submit()">
                                            <?php foreach ($statuses as $st): ?>
                                                <option
                                                    value="<?= (int) $st['id_status'] ?>"
                                                    <?= (int) $row['id_status'] === (int) $st['id_status'] ? 'selected' : '' ?>
                                                >
                                                    <?= e($st['status_label']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td class="actions-cell">
                                    <a href="task_form.php?id=<?= (int) $row['id_task_'] ?>">Edit</a>
                                    <form
                                        method="POST"
                                        action="actions/delete_task.php"
                                        class="inline-form"
                                        onsubmit="return confirm('Are you sure you want to delete this task?');"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                                        <input type="hidden" name="id_task_" value="<?= (int) $row['id_task_'] ?>">
                                        <button type="submit" class="btn-danger-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
