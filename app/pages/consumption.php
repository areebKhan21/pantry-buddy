<?php
require_once __DIR__ . '/../includes/auth.php';
$userId = requireLogin();
require __DIR__ . '/../includes/index-db.php';

try {
    require __DIR__ . '/../includes/connect-db.php';
    $log = getConsumptionLog($db, $userId);
} catch (RuntimeException $error) {
    error_log('Pantry Buddy database error: ' . $error->getMessage());
    http_response_code(500);
    exit('Database request failed.');
}

if (!function_exists('escape_html')) {
    function escape_html($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$counts = ['total' => count($log), 'eaten' => 0, 'wasted' => 0];
foreach ($log as $entry) {
    if (isset($counts[$entry['type']])) {
        $counts[$entry['type']]++;
    }
}

$type_filter = $_GET['type'] ?? '';
if (in_array($type_filter, ['eaten', 'wasted'], true)) {
    $log = array_filter($log, fn($e) => $e['type'] === $type_filter);
}

$pageTitle = 'Consumption Log';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="dashboard-title">Consumption Log</h1>
            <p class="text-muted mb-0">
                A history of the food you have eaten or thrown away.
            </p>
        </div>

        <a href="inventory.php" class="btn btn-outline-secondary">Back to Inventory</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card stat-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Entries</p>
                    <h2 class="fw-bold"><?= escape_html($counts['total']) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card border-start border-success border-4">
                <div class="card-body">
                    <p class="text-muted mb-1">Eaten</p>
                    <h2 class="fw-bold text-success"><?= escape_html($counts['eaten']) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card border-start border-danger border-4">
                <div class="card-body">
                    <p class="text-muted mb-1">Wasted</p>
                    <h2 class="fw-bold text-danger"><?= escape_html($counts['wasted']) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <div class="card inventory-card">

        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold">History</h5>
            <div class="btn-group btn-group-sm">
                <a href="consumption.php"
                   class="btn btn-outline-secondary <?= $type_filter === '' ? 'active' : '' ?>">All</a>
                <a href="consumption.php?type=eaten"
                   class="btn btn-outline-secondary <?= $type_filter === 'eaten' ? 'active' : '' ?>">Eaten</a>
                <a href="consumption.php?type=wasted"
                   class="btn btn-outline-secondary <?= $type_filter === 'wasted' ? 'active' : '' ?>">Wasted</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Food</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>

                <?php if (empty($log)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            Nothing logged yet. Use "Log Consumption" on the inventory page.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($log as $entry): ?>
                        <tr>
                            <td><?= escape_html($entry['date']) ?></td>
                            <td class="fw-semibold"><?= escape_html($entry['name']) ?></td>
                            <td><?= escape_html($entry['category']) ?></td>
                            <td>
                                <?= escape_html((float)$entry['amount']) ?>
                                <?= escape_html($entry['unit']) ?>
                            </td>
                            <td>
                                <?php if ($entry['type'] === 'wasted'): ?>
                                    <span class="badge bg-danger">Wasted</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Eaten</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

</div>

<footer class="text-center text-muted py-4">
    Pantry Buddy &copy; <?= date('Y') ?>
</footer>

</body>
</html>