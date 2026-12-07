<?php
$userId = requireLogin();
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$shortestFirst = ($_GET['sort'] ?? '') === 'cooking_time';
$readyOnly = ($_GET['sort'] ?? '') === 'ready_to_cook';
$orderBy = $shortestFirst ? 'CookingTime, RecipeName, RID' : 'RecipeName, RID';

try {
    require __DIR__ . '/../includes/connect-db.php';
    $statement = $db->prepare(
        'SELECT RID, RecipeName, Instructions, CookingTime
         FROM Recipe
         WHERE LOCATE(LOWER(?), LOWER(RecipeName)) > 0
         ORDER BY ' . $orderBy
    );
    $statement->execute([$search]);
    $recipes = $statement->fetchAll(PDO::FETCH_ASSOC);

    $ingredientsByRecipe = [];
    $readyByRecipe = [];
    if ($recipes) {
        $recipeIds = array_column($recipes, 'RID');
        $placeholders = implode(', ', array_fill(0, count($recipeIds), '?'));
        $statement = $db->prepare(
            'SELECT ri.RID, ri.Amount, ri.Unit, f.FoodName, f.Calories,
                    COALESCE(stock.Available, 0) >= ri.Amount AS InStock
             FROM RecipeIngredient ri
             JOIN Food f ON f.FID = ri.FID
             LEFT JOIN (
                 SELECT FID, SUM(Amount) AS Available
                 FROM FoodItem
                 WHERE UID = ? AND ExpirationDate >= CURRENT_DATE
                 GROUP BY FID
             ) stock ON stock.FID = ri.FID
             WHERE ri.RID IN (' . $placeholders . ')
             ORDER BY f.FoodName, f.FID'
        );
        $statement->execute([$userId, ...$recipeIds]);
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $ingredient) {
            $recipeId = $ingredient['RID'];
            $ingredientsByRecipe[$recipeId][] = $ingredient;
            $readyByRecipe[$recipeId] = ($readyByRecipe[$recipeId] ?? true) && (bool) $ingredient['InStock'];
        }
    }
    if ($readyOnly) {
        $recipes = array_filter($recipes, fn ($recipe) => $readyByRecipe[$recipe['RID']] ?? false);
    } elseif (!$shortestFirst) {
        usort($recipes, fn ($a, $b) =>
            ($readyByRecipe[$b['RID']] ?? false) <=> ($readyByRecipe[$a['RID']] ?? false)
        );
    }
} catch (RuntimeException $error) {
    error_log('Pantry Buddy recipes error: ' . $error->getMessage());
    http_response_code(500);
    exit('Database request failed.');
}

$pageTitle = 'Recipes';

function recipeCalories(array $ingredients): ?float
{
    if (!$ingredients) {
        return null;
    }

    $calories = 0.0;
    foreach ($ingredients as $ingredient) {
        $calories += $ingredient['Calories'] * $ingredient['Amount'];
    }
    return $calories;
}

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
                            <option value="all" <?= !$shortestFirst && !$readyOnly ? 'selected' : '' ?>>All Recipes</option>
                            <option value="cooking_time" <?= $shortestFirst ? 'selected' : '' ?>>Cooking Time (shortest)</option>
                            <option value="ready_to_cook" <?= $readyOnly ? 'selected' : '' ?>>Ready to Cook</option>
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
            <p class="text-muted"><?= $readyOnly ? 'No matching recipes are ready to cook.' : 'No recipes found.' ?></p>
        <?php endif; ?>

        <div class="d-grid gap-3">
            <?php foreach ($recipes as $recipe): ?>
                <?php $modalId = 'recipe-' . (int) $recipe['RID']; ?>
                <article class="card stat-card">
                    <div class="card-body d-flex align-items-start justify-content-between gap-3">
                        <div class="text-break">
                            <h2 class="h5 dashboard-title">
                                <button type="button" class="btn btn-link text-reset fw-bold text-start p-0 stretched-link"
                                        data-bs-toggle="modal" data-bs-target="#<?= $modalId ?>">
                                    <?= htmlspecialchars($recipe['RecipeName']) ?>
                                </button>
                            </h2>
                            <p class="recipe-description text-muted mb-0"><?= htmlspecialchars($recipe['Instructions']) ?></p>
                        </div>
                        <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 flex-shrink-0">
                            <?php if ($readyByRecipe[$recipe['RID']] ?? false): ?>
                                <span class="badge bg-success">Ready to Cook</span>
                            <?php endif; ?>
                            <span class="text-muted text-nowrap"><?= (int) $recipe['CookingTime'] ?> min</span>
                        </div>
                    </div>
                </article>

                <div class="modal fade" id="<?= $modalId ?>" tabindex="-1"
                     aria-labelledby="<?= $modalId ?>-title" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title h5" id="<?= $modalId ?>-title"><?= htmlspecialchars($recipe['RecipeName']) ?></h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <?php
                                $ingredients = $ingredientsByRecipe[$recipe['RID']] ?? [];
                                $calories = recipeCalories($ingredients);
                                ?>
                                <p class="h6">Cooking time: <?= (int) $recipe['CookingTime'] ?> min</p>
                                <p class="h6 mb-3">Calories: <?= $calories === null ? 'Unavailable' : rtrim(rtrim(number_format($calories, 4), '0'), '.') . ' cal' ?></p>
                                <h3 class="h6">Ingredients</h3>
                                <?php if ($ingredients): ?>
                                    <ul>
                                        <?php foreach ($ingredients as $ingredient): ?>
                                            <?php $amount = rtrim(rtrim(number_format((float) $ingredient['Amount'], 2, '.', ''), '0'), '.'); ?>
                                            <li><?= htmlspecialchars(trim($amount . ' ' . $ingredient['Unit'] . ' ' . $ingredient['FoodName'])) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-muted">No ingredients listed.</p>
                                <?php endif; ?>
                                <h3 class="h6">Recipe</h3>
                                <p class="mb-0"><?= nl2br(htmlspecialchars($recipe['Instructions'])) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
