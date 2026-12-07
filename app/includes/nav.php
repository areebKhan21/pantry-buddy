<nav class="site-nav" aria-label="Main navigation">
    <?php if (isset($_SESSION['uid'])): ?>
        <a href="/">Home</a>
        <a href="/recipes.php">Recipes</a>
        <a href="/consumption.php">Consumption Log</a>
        <a href="/notifications.php">Notifications</a>
        <form action="/logout.php" method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
            <button type="submit" class="btn btn-outline-success btn-sm">Log out</button>
        </form>
        <span class="ms-auto text-end text-break">Hello, <?= htmlspecialchars($_SESSION['username']) ?>!</span>
    <?php else: ?>
        <a href="/login.php">Login</a>
        <a href="/register.php">Register</a>
    <?php endif; ?>
</nav>
