<?php
requireLogin();
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$shortestFirst = ($_GET['sort'] ?? '') === 'cooking_time';
$orderBy = $shortestFirst ? 'CookingTime, RecipeName, RID' : 'RecipeName, RID';

try {
    require __DIR__ . '/../includes/connect-db.php';
    $statement = $db->prepare(
        'SELECT RecipeName, Instructions, CookingTime
         FROM Recipe
         WHERE LOCATE(LOWER(?), LOWER(RecipeName)) > 0
         ORDER BY ' . $orderBy
    );
    $statement->execute([$search]);
    $recipes = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (RuntimeException $error) {
    error_log('Pantry Buddy recipes error: ' . $error->getMessage());
    http_response_code(500);
    exit('Database request failed.');
}

$pageTitle = 'Recipes';
require __DIR__ . '/../includes/header.php';
?>
    <main class="container py-4">
        <h1 class="dashboard-title mb-4">Recipes</h1>

        <div class="card stat-card mb-4">
            <div class="card-body">
                <form action="/recipes.php" method="get" class="row g-3 align-items-end">
                    <div class="col-md">
                        <label for="recipe-search" class="form-label">Search</label>
                        <input type="search" id="recipe-search" name="search" class="form-control"
                               value="<?= htmlspecialchars($search) ?>" placeholder="Search recipes">
                    </div>
                    <div class="col-md-3">
                        <label for="recipe-sort" class="form-label">Sort By</label>
                        <select id="recipe-sort" name="sort" class="form-select">
                            <option value="all" <?= !$shortestFirst ? 'selected' : '' ?>>All Recipes</option>
                            <option value="cooking_time" <?= $shortestFirst ? 'selected' : '' ?>>Cooking Time (shortest)</option>
                        </select>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-success">Apply Filters</button>
                        <a href="/recipes.php" class="btn btn-outline-secondary">Clear Filters</a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!$recipes): ?>
            <p class="text-muted">No recipes found.</p>
        <?php endif; ?>

        <div class="d-grid gap-3">
            <?php foreach ($recipes as $recipe): ?>
                <article class="card stat-card">
                    <div class="card-body d-flex align-items-start justify-content-between gap-3">
                        <div class="text-break">
                            <h2 class="h5 dashboard-title"><?= htmlspecialchars($recipe['RecipeName']) ?></h2>
                            <p class="recipe-description text-muted mb-0"><?= htmlspecialchars($recipe['Instructions']) ?></p>
                        </div>
                        <span class="text-muted text-nowrap flex-shrink-0"><?= (int) $recipe['CookingTime'] ?> min</span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>
