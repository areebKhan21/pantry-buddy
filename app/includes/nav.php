<nav aria-label="Main navigation">
    <a href="/">Home</a>
    <?php if (isset($_SESSION['uid'])): ?>
        <form action="/logout.php" method="post" style="display: inline">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
            <button type="submit">Log out</button>
        </form>
    <?php else: ?>
        <a href="/login.php">Login</a>
        <a href="/register.php">Register</a>
    <?php endif; ?>
</nav>
