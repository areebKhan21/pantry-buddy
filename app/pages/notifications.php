<?php
$userId = requireLogin();

try {
    require __DIR__ . '/../includes/connect-db.php';
    $statement = $db->prepare(
        'SELECT n.NID, n.Message, f.FoodName,
                TIMESTAMPDIFF(SECOND, n.Scheduled, CURRENT_TIMESTAMP) AS SecondsAgo
         FROM Notifications n
         LEFT JOIN RelatedTo rt ON rt.NID = n.NID AND n.Type = \'Expiration\'
         LEFT JOIN FoodItem fi ON fi.IID = rt.IID AND fi.UID = n.UID
         LEFT JOIN Food f ON f.FID = fi.FID
         WHERE n.UID = ? AND n.Scheduled <= CURRENT_TIMESTAMP
         ORDER BY n.Scheduled DESC, n.NID DESC, f.FoodName'
    );
    $statement->execute([$userId]);
    $notifications = [];
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $id = $row['NID'];
        $notifications[$id] ??= $row + ['Foods' => []];
        if ($row['FoodName'] !== null) {
            $notifications[$id]['Foods'][$row['FoodName']] = $row['FoodName'];
        }
    }
} catch (RuntimeException $error) {
    error_log('Pantry Buddy notifications error: ' . $error->getMessage());
    http_response_code(500);
    exit('Database request failed.');
}

function notificationTimeAgo(int $seconds): string
{
    foreach (['day' => 86400, 'hour' => 3600, 'minute' => 60] as $unit => $duration) {
        $count = intdiv($seconds, $duration);
        if ($count > 0) {
            return $count . ' ' . $unit . ($count === 1 ? '' : 's') . ' ago';
        }
    }
    return 'Just now';
}

$pageTitle = 'Notifications';
require __DIR__ . '/../includes/header.php';
?>
    <main class="container py-4">
        <h1 class="dashboard-title mb-4">Notifications</h1>

        <div class="card inventory-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Message</th>
                            <th scope="col">Sent</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$notifications): ?>
                            <tr>
                                <td colspan="2" class="text-center py-4 text-muted">No notifications yet.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($notifications as $notification): ?>
                            <?php $message = $notification['Foods']
                                ? 'Your ' . implode(', ', $notification['Foods']) . ' is about to expire!'
                                : $notification['Message']; ?>
                            <tr>
                                <td><?= htmlspecialchars($message) ?></td>
                                <td class="text-nowrap"><?= notificationTimeAgo((int) $notification['SecondsAgo']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
