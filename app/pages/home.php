<?php
require __DIR__ . '/../includes/auth.php';

$displayName = $_SESSION['username'] ?? 'future user';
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
        <p>Hello, <?= htmlspecialchars($displayName) ?>!</p>
    </main>
</body>
</html>
