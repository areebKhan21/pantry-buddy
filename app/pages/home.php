<?php
require __DIR__ . '/../includes/index-db.php';

try {
    require __DIR__ . '/../includes/connect-db.php';
    $user = getUser($db, 1);
} catch (RuntimeException $error) {
    error_log('Pantry Buddy database error: ' . $error->getMessage());
    http_response_code(500);
    exit('Database request failed.');
}

if ($user === null) {
    http_response_code(404);
    exit('Test user not found.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Pantry Buddy</title>
</head>
<body>
    <?php require __DIR__ . '/../includes/nav.php'; ?>
    <main>
        <p>Hello, <?= htmlspecialchars($user['Username']) ?></p>
    </main>
</body>
</html>
