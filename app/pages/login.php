<?php
if (isset($_SESSION['uid'])) {
    header('Location: /', true, 303);
    exit;
}

$registered = $_SESSION['registered'] ?? false;
unset($_SESSION['registered']);
$name = $message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
    $pwd = $_POST['pwd'] ?? null;

    if (!validFormToken()) {
        $message = 'The form expired. Please try again.';
    } elseif ($name === '' || !is_string($pwd) || $pwd === '') {
        $message = 'Enter your username and password.';
    } else {
        try {
            require __DIR__ . '/../includes/connect-db.php';
            $statement = $db->prepare('SELECT UID, Username, PassHash FROM `User` WHERE Username = ?');
            $statement->execute([$name]);
            $user = $statement->fetch(PDO::FETCH_ASSOC);

            if ($user && strlen($pwd) <= 72 && password_verify($pwd, $user['PassHash'])) {
                session_regenerate_id(true);
                $_SESSION = ['uid' => (int) $user['UID'], 'username' => $user['Username']];
                header('Location: /', true, 303);
                exit;
            }
            $message = 'Username and password do not match.';
        } catch (RuntimeException $error) {
            error_log('Pantry Buddy login error: ' . $error->getMessage());
            $message = 'Login is temporarily unavailable.';
        }
    }
}
$pageTitle = 'Login';
require __DIR__ . '/../includes/header.php';
?>
    <main class="container py-5">
        <div class="card stat-card auth-card mx-auto p-4 p-sm-5">
            <h1 class="dashboard-title h2 mb-4">Login</h1>
            <?php if ($registered): ?>
                <p class="alert alert-success" role="status">Account created. Please log in.</p>
            <?php endif; ?>
            <?php if ($message !== ''): ?>
                <p class="alert alert-danger" role="alert"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>
            <form action="/login.php" method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                <label for="name" class="form-label">Username</label>
                <input id="name" type="text" name="name" class="form-control mb-3" value="<?= htmlspecialchars($name) ?>" maxlength="20" autocomplete="username" required>
                <label for="pwd" class="form-label">Password</label>
                <input id="pwd" type="password" name="pwd" class="form-control mb-4" autocomplete="current-password" required>
                <input type="submit" value="Login" class="btn btn-success w-100">
            </form>
            <p class="d-flex flex-wrap align-items-center justify-content-center gap-2 border-top pt-3 mt-4 mb-0">
                Don't have an account? <a href="/register.php" class="btn btn-outline-success">Register</a>
            </p>
        </div>
    </main>
</body>
</html>
