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

$fromDate   = isset($_GET['from_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from_date']) ? $_GET['from_date'] : '';
$toDate     = isset($_GET['to_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to_date']) ? $_GET['to_date'] : '';
$categoryId = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int) $_GET['category_id'] : null;
$priorityId = isset($_GET['priority_id']) && $_GET['priority_id'] !== '' ? (int) $_GET['priority_id'] : null;
$statusId   = isset($_GET['status_id']) && $_GET['status_id'] !== '' ? (int) $_GET['status_id'] : null;

$statusCounts   = $taskModel->getStatusCounts($fromDate ?: null, $toDate ?: null);
$priorityCounts = $taskModel->getPriorityCounts($fromDate ?: null, $toDate ?: null);
$categoryCounts = $taskModel->getCategoryCounts($fromDate ?: null, $toDate ?: null);

$filteredForReport = $taskModel->getFilteredTasks([
    'category_id' => $categoryId,
    'priority_id' => $priorityId,
    'status_id'   => $statusId,
    'sort'        => 'deadline_asc',
]);

if ($fromDate !== '' && $toDate !== '') {
    $filteredForReport = array_values(array_filter(
        $filteredForReport,
        static fn(array $task): bool => !empty($task['deadline'])
            && $task['deadline'] >= $fromDate
            && $task['deadline'] <= $toDate
    ));
}

$totalTasks = array_sum(array_map(static fn(array $r): int => (int) $r['total'], $statusCounts));
$avgCompletion = count($filteredForReport) > 0
    ? round(array_sum(array_map(static fn(array $r): int => (int) $r['completion_pct'], $filteredForReport)) / count($filteredForReport), 1)
    : 0.0;

$chartPayload = [
    'status' => [
        'labels' => array_column($statusCounts, 'status_label'),
        'values' => array_map('intval', array_column($statusCounts, 'total')),
    ],
    'priority' => [
        'labels' => array_column($priorityCounts, 'level'),
        'values' => array_map('intval', array_column($priorityCounts, 'total')),
    ],
    'category' => [
        'labels' => array_column($categoryCounts, 'categoryname_'),
        'values' => array_map('intval', array_column($categoryCounts, 'total')),
    ],
];

$categories = $categoryModel->getAll();
$priorities = $priorityModel->getAll();
$statuses   = $statusModel->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics & Reports — Task Manager</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <header class="topbar">
        <h1>Task Analytics & Reports</h1>
        <nav class="nav-links">
            <a href="index.php">Dashboard</a>
            <a href="task_form.php">+ New Task</a>
            <a href="analytics.php">Analytics</a>
            <a href="actions/export_csv.php">Export CSV</a>
        </nav>
    </header>

    <main class="container">
        <section class="stats-grid">
            <div class="stat-card">
                <span>Active Tasks (In Range)</span>
                <strong><?= (int) $totalTasks ?></strong>
            </div>
            <div class="stat-card">
                <span>Filtered Report Tasks</span>
                <strong><?= count($filteredForReport) ?></strong>
            </div>
            <div class="stat-card">
                <span>Average Completion</span>
                <strong><?= e((string) $avgCompletion) ?>%</strong>
            </div>
        </section>

        <section class="filter-panel">
            <form method="GET" action="analytics.php" class="filter-form">
                <label>
                    From:
                    <input type="date" name="from_date" value="<?= e($fromDate) ?>">
                </label>

                <label>
                    To:
                    <input type="date" name="to_date" value="<?= e($toDate) ?>">
                </label>

                <select name="category_id">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id_category'] ?>" <?= $categoryId === (int) $cat['id_category'] ? 'selected' : '' ?>>
                            <?= e($cat['categoryname_']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="priority_id">
                    <option value="">All Priorities</option>
                    <?php foreach ($priorities as $prio): ?>
                        <option value="<?= (int) $prio['id_priority'] ?>" <?= $priorityId === (int) $prio['id_priority'] ? 'selected' : '' ?>>
                            <?= e($prio['level']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="status_id">
                    <option value="">All Statuses</option>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= (int) $st['id_status'] ?>" <?= $statusId === (int) $st['id_status'] ? 'selected' : '' ?>>
                            <?= e($st['status_label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Apply Filters</button>
                <a href="analytics.php" class="btn-secondary">Reset</a>
            </form>
        </section>

        <section class="charts-grid">
            <div class="chart-card">
                <h2>Tasks by Status</h2>
                <canvas id="statusChart"></canvas>
            </div>
            <div class="chart-card">
                <h2>Tasks by Priority</h2>
                <canvas id="priorityChart"></canvas>
            </div>
            <div class="chart-card">
                <h2>Tasks by Category</h2>
                <canvas id="categoryChart"></canvas>
            </div>
        </section>

        <section class="table-wrapper">
            <h2>Filtered Report Details</h2>
            <table class="task-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Completion</th>
                        <th>Deadline</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($filteredForReport)): ?>
                        <tr>
                            <td colspan="6">No tasks match the selected criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($filteredForReport as $item): ?>
                            <tr>
                                <td><?= e($item['title']) ?></td>
                                <td><?= e($item['categoryname_']) ?></td>
                                <td><?= e($item['priority_level']) ?></td>
                                <td><?= e($item['status_label']) ?></td>
                                <td><?= (int) $item['completion_pct'] ?>%</td>
                                <td><?= !empty($item['deadline']) ? e($item['deadline']) : 'N/A' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>

    <script>
        window.TASK_ANALYTICS_DATA = <?= json_encode($chartPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    </script>
    <script src="assets/js/charts.js"></script>
</body>
</html>
