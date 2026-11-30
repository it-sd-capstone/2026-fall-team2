<?php

require_once __DIR__ . '/includes/auth.php';
$userId = requireLogin();

require __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/recipe-management.php';

$errorMessage = '';
$recipe = null;

$recipeId = filter_var(
    inputText($_GET, 'id'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
}

if ($recipeId === false) {
    http_response_code(400);
    $errorMessage = 'Choose a recipe using a valid recipe ID.';
} else {
    $recipe = getOwnedRecipe($pdo, $recipeId, $userId);

    if ($recipe === null) {
        http_response_code(404);
        $errorMessage = 'This recipe is unavailable or belongs to another user.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $statement = $pdo->prepare(
                'DELETE FROM recipes
                 WHERE recipe_id = :recipe_id AND user_id = :user_id'
            );

            $statement->execute([
                'recipe_id' => $recipeId,
                'user_id' => $userId,
            ]);

            header('Location: my-recipes.php?deleted=1');
            exit;
        } catch (PDOException $error) {
            error_log($error->getMessage());
            http_response_code(500);
            $errorMessage = 'The recipe could not be deleted. Please try again.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="account-panel">
    <h2>Delete recipe</h2>

    <?php if ($errorMessage !== ''): ?>
        <p role="alert"><?php echo escapeHtml($errorMessage); ?></p>
        <p><a href="my-recipes.php">Back to My Recipes</a></p>
    <?php else: ?>
        <p>
            Are you sure you want to delete
            <strong><?php echo escapeHtml($recipe['title']); ?></strong>?
            This cannot be undone.
        </p>

        <form method="post" class="entry-form">
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo escapeHtml(csrfToken()); ?>"
            >

            <button type="submit">Delete recipe</button>
            <a href="my-recipes.php">Cancel</a>
        </form>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>