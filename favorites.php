<?php

require_once __DIR__ . '/includes/auth.php';
$userId = requireLogin();

require __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/recipes.php';

$sort = inputText($_GET, 'sort') ?: 'newest';
$orderBy = getOrderBy($sort, 'newest');

$recipes = [];
$errorMessage = '';

try {
    $statement = $pdo->prepare(
        "SELECT recipes.recipe_id, recipes.title,
                recipes.prep_time, recipes.bake_time,
                recipes.created_at,
                (SELECT COUNT(*)
                 FROM steps
                 WHERE steps.recipe_id = recipes.recipe_id) AS step_count
         FROM recipes
         WHERE EXISTS (
            SELECT 1
            FROM favorites
            WHERE favorites.recipe_id = recipes.recipe_id
                AND favorites.user_id = :user_id
         )
         ORDER BY $orderBy"
    );

    $statement->execute(['user_id' => $userId]);
    $recipes = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    $errorMessage = 'Your favorites could not be loaded. Please try again later.';
}

include __DIR__ . '/includes/header.php';
?>

<section class="account-panel">
    <div class="results-header">
        <h2>My Favorites</h2>
        <?php include __DIR__ . '/includes/sort-form.php'; ?>
    </div>

    <?php if ($errorMessage !== ''): ?>
        <p role="alert"><?php echo escapeHtml($errorMessage); ?></p>
    <?php elseif ($recipes === []): ?>
        <p>You have not saved any favorites yet</p>
        <p>
            <a href="index.php">Browse recipes</a>
            and open a recipe to add it to your favorites.
        </p>
        <?php else: ?>
            <div class="recipe-grid">
                <?php foreach ($recipes as $recipe): ?>
                    <article class="recipe-card">
                        <h3>
                            <a href="recipe.php?id=<?php echo (int)$recipe['recipe_id']; ?>">
                                <?php echo escapeHtml($recipe['title']); ?>
                            </a>
                        </h3>

                        <p>
                            Prep time -
                            <?php echo (int)$recipe['prep_time']; ?> minutes
                        </p>

                        <p>
                            Bake time -
                            <?php echo (int)$recipe['bake_time']; ?> minutes
                        </p>

                        <a href="recipe.php?id=<?php echo (int)$recipe['recipe_id']; ?>">
                            View recipe or remove favorite
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>