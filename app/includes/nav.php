<nav class="site-nav" aria-label="Main navigation">
    <a href="/">Home</a>
    <?php if (isset($_SESSION['uid'])): ?>
        <a href="/inventory.php">Inventory</a>
        <a href="/consumption.php">Consumption Log</a>
        <form action="/logout.php" method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
            <button type="submit" class="btn btn-outline-success btn-sm">Log out</button>
        </form>
    <?php else: ?>
        <a href="/login.php">Login</a>
        <a href="/register.php">Register</a>
    <?php endif; ?>
</nav>
