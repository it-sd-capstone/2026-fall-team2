<?php

require_once __DIR__ . '/includes/auth.php';
$userId = requireLogin();

require __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/recipes.php';

$sort = inputText($_GET, 'sort') ?: 'newest';
$orderBy = getOrderBy($sort, 'newest');

$statement = $pdo->prepare(
    "SELECT recipe_id, title, prep_time, bake_time,
        (SELECT COUNT(*)
         FROM steps
         WHERE steps.recipe_id = recipes.recipe_id) AS step_count
     FROM recipes
     WHERE user_id = :user_id
     ORDER BY $orderBy"
);

$statement->execute(['user_id' => $userId]);
$recipes = $statement->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<section class="account-panel">
    <div class="results-header">
        <h2>My Recipes</h2>
        <?php include __DIR__ . '/includes/sort-form.php'; ?>
    </div>

    <?php if (inputText($_GET, 'deleted') === '1'): ?>
        <p role="status">Your recipe was deleted.</p>
    <?php endif; ?>

    <p><a href="add-recipe.php">Add a recipe</a></p>

    <?php if ($recipes === []): ?>
        <p>You have not added any recipes yet.</p>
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
                        Prep time —
                        <?php echo (int)$recipe['prep_time']; ?> minutes
                    </p>

                    <p>
                        Bake time —
                        <?php echo (int)$recipe['bake_time']; ?> minutes
                    </p>

                    <div class="recipe-actions">
                        <a href="edit-recipe.php?id=<?php echo (int)$recipe['recipe_id']; ?>">
                            Edit
                        </a>

                        <a href="delete-recipe.php?id=<?php echo (int)$recipe['recipe_id']; ?>">
                            Delete
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>