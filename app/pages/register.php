<?php
require __DIR__ . '/../includes/auth.php';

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">
</head>
<body>
    <?php require __DIR__ . '/../includes/nav.php'; ?>
    <main class="container">
        <h1>Register</h1>
        <?php if ($message !== ''): ?>
            <p class="text-danger" role="alert"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <form action="/register.php" method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
            <label for="name">Username:</label>
            <input id="name" type="text" name="name" value="<?= htmlspecialchars($name) ?>" maxlength="20" autocomplete="username" required><br>
            <label for="emailaddr">Email:</label>
            <input id="emailaddr" type="email" name="emailaddr" value="<?= htmlspecialchars($email) ?>" maxlength="320" autocomplete="email" required><br>
            <label for="pwd">Password:</label>
            <input id="pwd" type="password" name="pwd" autocomplete="new-password" required><br>
            <input type="submit" value="Register" class="btn btn-primary">
        </form>
    </main>
</body>
</html>
