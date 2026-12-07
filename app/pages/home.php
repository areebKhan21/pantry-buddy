<?php
$displayName = $_SESSION['username'] ?? 'future user';
require __DIR__ . '/../includes/header.php';
?>
    <main class="container py-5">
        <p>Hello, <?= htmlspecialchars($displayName) ?>!</p>
    </main>
</body>
</html>
