<?php
if (isset($_SESSION['uid'])) {
    header('Location: /', true, 303);
    exit;
}

$name = $email = $message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
    $email = trim(is_string($_POST['emailaddr'] ?? null) ? $_POST['emailaddr'] : '');
    $pwd = $_POST['pwd'] ?? null;

    if (!validFormToken()) {
        $message = 'The form expired. Please try again.';
    } elseif (!preg_match('/^.{1,20}$/usD', $name)) {
        $message = 'Enter a username of 1 to 20 characters.';
    } elseif (strlen($email) > 320 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a valid email address.';
    } elseif (!is_string($pwd) || $pwd === '' || strlen($pwd) > 72 || str_contains($pwd, "\0")) {
        $message = 'Enter a password up to 72 bytes long.';
    } else {
        try {
            require __DIR__ . '/../includes/connect-db.php';
            $statement = $db->prepare('INSERT INTO `User` (Username, Email, PassHash) VALUES (?, ?, ?)');
            $statement->execute([$name, $email, password_hash($pwd, PASSWORD_BCRYPT)]);
            $_SESSION['registered'] = true;
            header('Location: /login.php', true, 303);
            exit;
        } catch (RuntimeException $error) {
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062) {
                $message = 'That username or email address is already in use.';
            } else {
                error_log('Pantry Buddy registration error: ' . $error->getMessage());
                $message = 'Registration is temporarily unavailable.';
            }
        }
    }
}
$pageTitle = 'Register';
require __DIR__ . '/../includes/header.php';
?>
    <main class="container py-5">
        <div class="card stat-card auth-card mx-auto p-4 p-sm-5">
            <h1 class="dashboard-title h2 mb-4">Register</h1>
            <?php if ($message !== ''): ?>
                <p class="alert alert-danger" role="alert"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>
            <form action="/register.php" method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                <label for="name" class="form-label">Username</label>
                <input id="name" type="text" name="name" class="form-control mb-3" value="<?= htmlspecialchars($name) ?>" maxlength="20" autocomplete="username" required>
                <label for="emailaddr" class="form-label">Email</label>
                <input id="emailaddr" type="email" name="emailaddr" class="form-control mb-3" value="<?= htmlspecialchars($email) ?>" maxlength="320" autocomplete="email" required>
                <label for="pwd" class="form-label">Password</label>
                <input id="pwd" type="password" name="pwd" class="form-control mb-4" autocomplete="new-password" required>
                <input type="submit" value="Register" class="btn btn-success w-100">
            </form>
            <p class="d-flex flex-wrap align-items-center justify-content-center gap-2 border-top pt-3 mt-4 mb-0">
                Already have an account? <a href="/login.php" class="btn btn-outline-success">Login</a>
            </p>
        </div>
    </main>
</body>
</html>
