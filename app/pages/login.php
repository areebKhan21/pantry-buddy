<?php
require __DIR__ . '/../includes/auth.php';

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">
</head>
<body>
    <?php require __DIR__ . '/../includes/nav.php'; ?>
    <main class="container">
        <h1>Login</h1>
        <?php if ($registered): ?>
            <p role="status">Account created. Please log in.</p>
        <?php endif; ?>
        <?php if ($message !== ''): ?>
            <p class="text-danger" role="alert"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <form action="/login.php" method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
            <label for="name">Username:</label>
            <input id="name" type="text" name="name" value="<?= htmlspecialchars($name) ?>" maxlength="20" autocomplete="username" required><br>
            <label for="pwd">Password:</label>
            <input id="pwd" type="password" name="pwd" autocomplete="current-password" required><br>
            <input type="submit" value="Login" class="btn btn-primary">
        </form>
    </main>
</body>
</html>
