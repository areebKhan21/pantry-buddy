<?php
$userId = requireLogin();

try {
    require __DIR__ . '/../includes/connect-db.php';
    $statement = $db->prepare(
        'SELECT Message, TIMESTAMPDIFF(SECOND, Scheduled, CURRENT_TIMESTAMP) AS SecondsAgo
         FROM Notifications
         WHERE UID = ? AND Scheduled <= CURRENT_TIMESTAMP
         ORDER BY Scheduled DESC, NID DESC'
    );
    $statement->execute([$userId]);
    $notifications = $statement->fetchAll(PDO::FETCH_ASSOC);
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
                            <tr>
                                <td><?= htmlspecialchars($notification['Message']) ?></td>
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
